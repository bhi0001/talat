from __future__ import annotations

import argparse
import csv
import hashlib
import random
import re
import sqlite3

from collections import defaultdict
from datetime import datetime, timezone
from pathlib import Path
from typing import Any

from training.dataset import DEFAULT_DB_PATH


# =============================================================================
# Normalisation
# =============================================================================

def normalize_source(
    text: str,
) -> str:
    """
    Normalisation V3 de la source arabe tchadien romanisé.

    Objectifs :
    - uniformiser la casse ;
    - uniformiser les apostrophes ;
    - supprimer les espaces multiples ;
    - éviter les OOV artificiels comme Ana / ana.
    """

    text = str(
        text or ""
    )

    text = (
        text
        .strip()
        .lower()
        .replace("’", "'")
        .replace("‘", "'")
        .replace("`", "'")
    )

    text = re.sub(
        r"\s+",
        " ",
        text,
    )

    return text


def normalize_target(
    text: str,
) -> str:
    """
    Normalisation légère du français.

    Aucune modification sémantique automatique.
    """

    text = str(
        text or ""
    )

    text = (
        text
        .strip()
        .replace("’", "'")
        .replace("‘", "'")
        .replace("`", "'")
    )

    text = re.sub(
        r"\s+",
        " ",
        text,
    )

    text = re.sub(
        r"\s+([,.;:!?])",
        r"\1",
        text,
    )

    return text


# =============================================================================
# Arguments
# =============================================================================

def parse_args() -> argparse.Namespace:

    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — construction contrôlée "
            "du Dataset V3 à partir de V2."
        )
    )

    parser.add_argument(
        "--source-dataset-version-id",
        type=int,
        default=2,
        help=(
            "Version du dataset utilisée comme base. "
            "Par défaut : 2."
        ),
    )

    parser.add_argument(
        "--decisions",
        type=Path,
        default=Path(
            "training/output/"
            "dataset_v3_reviewed_decisions.csv"
        ),
        help=(
            "CSV contenant les décisions "
            "de nettoyage validées."
        ),
    )

    parser.add_argument(
        "--db-path",
        type=Path,
        default=DEFAULT_DB_PATH,
        help="Base SQLite KÉLOU.",
    )

    parser.add_argument(
        "--seed",
        type=int,
        default=2026,
    )

    parser.add_argument(
        "--train-ratio",
        type=float,
        default=0.80,
    )

    parser.add_argument(
        "--validation-ratio",
        type=float,
        default=0.10,
    )

    parser.add_argument(
        "--test-ratio",
        type=float,
        default=0.10,
    )

    parser.add_argument(
        "--ratio-tolerance",
        type=float,
        default=0.02,
        help=(
            "Tolérance maximale autorisée entre "
            "les ratios demandés et obtenus. "
            "Par défaut : 0.02."
        ),
    )

    parser.add_argument(
        "--name",
        type=str,
        default=None,
        help=(
            "Nom de Dataset V3. "
            "Si absent, un nom horodaté est généré."
        ),
    )

    parser.add_argument(
        "--commit",
        action="store_true",
        help=(
            "Écrit réellement V3 dans SQLite. "
            "Sans cette option : simulation uniquement."
        ),
    )

    return parser.parse_args()


# =============================================================================
# Validation
# =============================================================================

def validate_ratios(
    train_ratio: float,
    validation_ratio: float,
    test_ratio: float,
) -> None:

    ratios = [
        train_ratio,
        validation_ratio,
        test_ratio,
    ]

    if any(
        ratio <= 0
        for ratio in ratios
    ):
        raise ValueError(
            "Tous les ratios doivent être supérieurs à zéro."
        )

    total = sum(
        ratios
    )

    if abs(
        total - 1.0
    ) > 1e-9:
        raise ValueError(
            "train_ratio + validation_ratio + "
            "test_ratio doit être égal à 1."
        )


def validate_ratio_tolerance(
    tolerance: float,
) -> None:

    if (
        tolerance < 0
        or tolerance >= 1
    ):
        raise ValueError(
            "--ratio-tolerance doit être compris "
            "entre 0 et 1."
        )


# =============================================================================
# Chargement du dataset source
# =============================================================================

def load_source_dataset(
    connection: sqlite3.Connection,
    dataset_version_id: int,
) -> tuple[
    dict[str, Any],
    list[dict[str, Any]],
]:

    version_row = connection.execute(
        """
        SELECT *
        FROM dataset_versions
        WHERE id = ?
        """,
        (
            dataset_version_id,
        ),
    ).fetchone()

    if version_row is None:
        raise RuntimeError(
            f"Dataset version #{dataset_version_id} introuvable."
        )

    source_version = dict(
        version_row
    )

    rows = connection.execute(
        """
        SELECT
            dse.id AS split_entry_id,
            dse.split,

            ce.id AS corpus_entry_id,
            ce.external_id,
            ce.idx,
            ce.ar_td_latin,
            ce.fr,
            ce.status,
            ce.domain,
            ce.register,
            ce.quality_score,
            ce.issues,
            ce.suggestions,
            ce.source,
            ce.source_type,
            ce.created_by,
            ce.validated_by,
            ce.validated_at

        FROM dataset_split_entries AS dse

        INNER JOIN corpus_entries AS ce
            ON ce.id = dse.corpus_entry_id

        WHERE dse.dataset_version_id = ?

        ORDER BY dse.id ASC
        """,
        (
            dataset_version_id,
        ),
    ).fetchall()

    entries = [
        dict(row)
        for row in rows
    ]

    if not entries:
        raise RuntimeError(
            "Le dataset source ne contient aucune entrée."
        )

    return (
        source_version,
        entries,
    )


# =============================================================================
# Chargement des décisions V3
# =============================================================================

def load_decisions(
    path: Path,
) -> dict[str, dict[str, Any]]:

    if not path.exists():
        raise FileNotFoundError(
            f"Fichier de décisions introuvable : {path}"
        )

    with path.open(
        "r",
        encoding="utf-8-sig",
        newline="",
    ) as file:

        rows = list(
            csv.DictReader(
                file
            )
        )

    if not rows:
        raise RuntimeError(
            "Le fichier de décisions est vide."
        )

    groups = defaultdict(
        list
    )

    for row in rows:

        group_id = str(
            row.get(
                "group_id",
                "",
            )
        ).strip()

        source = normalize_source(
            row.get(
                "source",
                ""
            )
        )

        if not group_id:
            raise RuntimeError(
                "Une ligne du fichier de décisions "
                "ne possède pas de group_id."
            )

        if not source:
            raise RuntimeError(
                f"Le groupe {group_id} ne possède "
                "pas de source valide."
            )

        groups[
            group_id
        ].append(
            row
        )

    decisions = {}

    for group_id, values in groups.items():

        first = values[0]

        source = normalize_source(
            first["source"]
        )

        v3_decision = (
            first
            .get(
                "v3_group_decision",
                "",
            )
            .strip()
        )

        v3_target = (
            first
            .get(
                "v3_canonical_target",
                "",
            )
            .strip()
        )

        human_decision = (
            first
            .get(
                "human_decision",
                "",
            )
            .strip()
        )

        human_target = (
            first
            .get(
                "human_target",
                "",
            )
            .strip()
        )

        final_target = None
        final_decision = "unresolved"

        # -----------------------------------------------------------------
        # La décision humaine est prioritaire.
        # -----------------------------------------------------------------

        if human_decision in {
            "correct",
            "normalize",
            "keep",
        }:

            if human_target:

                final_target = (
                    normalize_target(
                        human_target
                    )
                )

            final_decision = (
                "human_validated"
            )

        # -----------------------------------------------------------------
        # Décision automatique considérée sûre.
        # -----------------------------------------------------------------

        elif (
            v3_decision
            == "auto_safe"
            and v3_target
        ):

            final_target = (
                normalize_target(
                    v3_target
                )
            )

            final_decision = (
                "auto_safe"
            )

        # -----------------------------------------------------------------
        # Cas encore à revoir.
        # -----------------------------------------------------------------

        elif human_decision == "review":

            final_decision = (
                "review"
            )

        else:

            final_decision = (
                v3_decision
                or "unresolved"
            )

        # -----------------------------------------------------------------
        # Une même source normalisée ne doit pas avoir deux décisions
        # incompatibles.
        # -----------------------------------------------------------------

        if source in decisions:

            previous = decisions[
                source
            ]

            if (
                previous["decision"]
                != final_decision
                or previous["target"]
                != final_target
            ):
                raise RuntimeError(
                    "Décisions contradictoires détectées "
                    f"pour la source : {source}"
                )

        decisions[
            source
        ] = {
            "group_id":
                group_id,

            "decision":
                final_decision,

            "target":
                final_target,
        }

    return decisions


# =============================================================================
# Préparation des entrées V3
# =============================================================================

def prepare_entries(
    source_entries: list[dict[str, Any]],
    decisions: dict[str, dict[str, Any]],
    source_dataset_version_id: int,
) -> tuple[
    list[dict[str, Any]],
    dict[str, int],
]:

    prepared = []

    stats = defaultdict(
        int
    )

    for original in source_entries:

        source = normalize_source(
            original["ar_td_latin"]
        )

        target = normalize_target(
            original["fr"]
        )

        if not source:

            stats[
                "empty_source_removed"
            ] += 1

            continue

        if not target:

            stats[
                "empty_target_removed"
            ] += 1

            continue

        decision = decisions.get(
            source
        )

        decision_type = (
            decision["decision"]
            if decision
            else "none"
        )

        # -----------------------------------------------------------------
        # Application uniquement des décisions sûres.
        # -----------------------------------------------------------------

        if (
            decision
            and decision["target"]
        ):

            target = decision[
                "target"
            ]

            if (
                decision_type
                == "auto_safe"
            ):

                stats[
                    "auto_safe_applied"
                ] += 1

            elif (
                decision_type
                == "human_validated"
            ):

                stats[
                    "human_decisions_applied"
                ] += 1

        elif decision:

            if decision_type in {
                "review",
                "manual_typography",
                "manual_equivalence",
                "semantic_review",
                "unresolved",
            }:

                stats[
                    "unresolved_preserved"
                ] += 1

        else:

            stats[
                "no_decision_required"
            ] += 1

        new_external_id = (
            f"v3-from-v"
            f"{source_dataset_version_id}"
            f"-corpus-"
            f"{original['corpus_entry_id']}"
        )

        prepared.append(
            {
                "original_corpus_entry_id":
                    int(
                        original[
                            "corpus_entry_id"
                        ]
                    ),

                "original_split":
                    original[
                        "split"
                    ],

                "external_id":
                    new_external_id,

                "idx":
                    original.get(
                        "idx"
                    ),

                "ar_td_latin":
                    source,

                "fr":
                    target,

                "status":
                    original.get(
                        "status"
                    )
                    or "validated",

                "domain":
                    original.get(
                        "domain"
                    )
                    or "non_classe",

                "register":
                    original.get(
                        "register"
                    )
                    or "general",

                "quality_score":
                    original.get(
                        "quality_score"
                    ),

                "issues":
                    original.get(
                        "issues"
                    ),

                "suggestions":
                    original.get(
                        "suggestions"
                    ),

                "source":
                    (
                        "KÉLOU Dataset V3 "
                        "derived from dataset "
                        f"version "
                        f"{source_dataset_version_id}"
                    ),

                "source_type":
                    "dataset_v3",

                "created_by":
                    original.get(
                        "created_by"
                    ),

                "validated_by":
                    original.get(
                        "validated_by"
                    ),

                "validated_at":
                    original.get(
                        "validated_at"
                    ),

                "decision_type":
                    decision_type,
            }
        )

    if not prepared:
        raise RuntimeError(
            "Aucune entrée V3 n'a pu être préparée."
        )

    return (
        prepared,
        stats,
    )


# =============================================================================
# Groupement des entrées par source normalisée
# =============================================================================

def group_entries_by_source(
    entries: list[dict[str, Any]],
) -> list[
    list[dict[str, Any]]
]:

    groups = defaultdict(
        list
    )

    for entry in entries:

        groups[
            entry["ar_td_latin"]
        ].append(
            entry
        )

    return list(
        groups.values()
    )


# =============================================================================
# Reconstruction groupée des splits
# =============================================================================

def assign_grouped_splits(
    groups: list[
        list[dict[str, Any]]
    ],
    seed: int,
    train_ratio: float,
    validation_ratio: float,
    test_ratio: float,
) -> dict[
    str,
    list[dict[str, Any]]
]:
    """
    Répartit les GROUPES de sources, et non les lignes isolées.

    Une même source normalisée ne peut donc jamais apparaître
    dans plusieurs splits.

    La sélection du prochain split repose sur le déficit relatif
    par rapport à sa taille cible.
    """

    random_generator = (
        random.Random(
            seed
        )
    )

    groups = list(
        groups
    )

    # Mélange reproductible.
    random_generator.shuffle(
        groups
    )

    # Stable sort : les groupes de même taille gardent
    # l'ordre aléatoire précédent.
    groups.sort(
        key=len,
        reverse=True,
    )

    total_entries = sum(
        len(group)
        for group in groups
    )

    if total_entries <= 0:
        raise RuntimeError(
            "Impossible de répartir un dataset vide."
        )

    targets = {
        "train":
            total_entries
            * train_ratio,

        "validation":
            total_entries
            * validation_ratio,

        "test":
            total_entries
            * test_ratio,
    }

    splits = {
        "train": [],
        "validation": [],
        "test": [],
    }

    current_counts = {
        "train": 0,
        "validation": 0,
        "test": 0,
    }

    split_names = [
        "train",
        "validation",
        "test",
    ]

    for group in groups:

        group_size = len(
            group
        )

        def relative_deficit(
            split_name: str,
        ) -> float:
            """
            1.0 signifie que le split est encore entièrement
            à remplir.

            0.0 signifie que sa cible est atteinte.

            Une valeur négative signifie que sa cible
            a déjà été dépassée.
            """

            target = targets[
                split_name
            ]

            current = current_counts[
                split_name
            ]

            if target <= 0:

                return float(
                    "-inf"
                )

            return (
                target
                - current
            ) / target

        selected_split = max(
            split_names,
            key=lambda split_name: (
                relative_deficit(
                    split_name
                ),

                # En cas d'égalité exacte :
                # train puis validation puis test.
                -split_names.index(
                    split_name
                ),
            ),
        )

        splits[
            selected_split
        ].extend(
            group
        )

        current_counts[
            selected_split
        ] += group_size

    return splits


# =============================================================================
# Statistiques
# =============================================================================

def calculate_statistics(
    splits: dict[
        str,
        list[dict[str, Any]]
    ],
) -> dict[str, Any]:

    train_count = len(
        splits["train"]
    )

    validation_count = len(
        splits["validation"]
    )

    test_count = len(
        splits["test"]
    )

    total = (
        train_count
        + validation_count
        + test_count
    )

    if total <= 0:
        raise RuntimeError(
            "Le dataset calculé est vide."
        )

    unique_sources = {
        entry[
            "ar_td_latin"
        ]
        for split_entries
        in splits.values()
        for entry
        in split_entries
    }

    return {
        "total":
            total,

        "train":
            train_count,

        "validation":
            validation_count,

        "test":
            test_count,

        "train_ratio":
            train_count
            / total,

        "validation_ratio":
            validation_count
            / total,

        "test_ratio":
            test_count
            / total,

        "unique_sources":
            len(
                unique_sources
            ),
    }


# =============================================================================
# Validation du chevauchement
# =============================================================================

def validate_no_source_overlap(
    splits: dict[
        str,
        list[dict[str, Any]]
    ],
) -> None:

    source_sets = {
        split_name: {
            entry[
                "ar_td_latin"
            ]
            for entry in entries
        }
        for split_name, entries
        in splits.items()
    }

    train_validation = (
        source_sets[
            "train"
        ]
        & source_sets[
            "validation"
        ]
    )

    train_test = (
        source_sets[
            "train"
        ]
        & source_sets[
            "test"
        ]
    )

    validation_test = (
        source_sets[
            "validation"
        ]
        & source_sets[
            "test"
        ]
    )

    if (
        train_validation
        or train_test
        or validation_test
    ):
        raise RuntimeError(
            "Erreur critique : chevauchement "
            "des sources après reconstruction "
            "des splits."
        )


# =============================================================================
# Validation des proportions
# =============================================================================

def validate_split_ratios(
    statistics: dict[str, Any],
    requested_train: float,
    requested_validation: float,
    requested_test: float,
    tolerance: float,
) -> None:

    errors = []

    comparisons = [
        (
            "train",
            statistics[
                "train_ratio"
            ],
            requested_train,
        ),

        (
            "validation",
            statistics[
                "validation_ratio"
            ],
            requested_validation,
        ),

        (
            "test",
            statistics[
                "test_ratio"
            ],
            requested_test,
        ),
    ]

    for (
        name,
        actual,
        expected,
    ) in comparisons:

        difference = abs(
            actual
            - expected
        )

        if difference > tolerance:

            errors.append(
                (
                    f"{name}: "
                    f"obtenu={actual:.4f}, "
                    f"attendu={expected:.4f}, "
                    f"écart={difference:.4f}"
                )
            )

    if errors:

        raise RuntimeError(
            "Les nouveaux splits sont trop éloignés "
            "des proportions demandées : "
            + " | ".join(
                errors
            )
        )


# =============================================================================
# Hash scientifique
# =============================================================================

def calculate_corpus_hash(
    splits: dict[
        str,
        list[dict[str, Any]]
    ],
) -> str:

    hasher = (
        hashlib.sha256()
    )

    for split_name in [
        "train",
        "validation",
        "test",
    ]:

        entries = sorted(
            splits[
                split_name
            ],
            key=lambda item: (
                item[
                    "ar_td_latin"
                ],

                item[
                    "fr"
                ],

                item[
                    "original_corpus_entry_id"
                ],
            ),
        )

        for entry in entries:

            payload = (
                f"{split_name}\t"
                f"{entry['ar_td_latin']}\t"
                f"{entry['fr']}\n"
            )

            hasher.update(
                payload.encode(
                    "utf-8"
                )
            )

    return (
        hasher.hexdigest()
    )


# =============================================================================
# Création réelle en SQLite
# =============================================================================

def commit_dataset(
    connection: sqlite3.Connection,
    *,
    source_version: dict[str, Any],
    splits: dict[
        str,
        list[dict[str, Any]]
    ],
    dataset_name: str,
    corpus_hash: str,
    seed: int,
    train_ratio: float,
    validation_ratio: float,
    test_ratio: float,
) -> int:

    existing = connection.execute(
        """
        SELECT id
        FROM dataset_versions
        WHERE name = ?
        LIMIT 1
        """,
        (
            dataset_name,
        ),
    ).fetchone()

    if existing is not None:

        raise RuntimeError(
            f"Une version nommée "
            f"'{dataset_name}' existe déjà "
            f"(id={existing['id']})."
        )

    same_hash = connection.execute(
        """
        SELECT id, name
        FROM dataset_versions
        WHERE corpus_hash = ?
        LIMIT 1
        """,
        (
            corpus_hash,
        ),
    ).fetchone()

    if same_hash is not None:

        raise RuntimeError(
            "Une version possédant déjà exactement "
            "le même corpus_hash existe : "
            f"#{same_hash['id']} "
            f"{same_hash['name']}."
        )

    now = datetime.now(
        timezone.utc
    ).strftime(
        "%Y-%m-%d %H:%M:%S"
    )

    statistics = (
        calculate_statistics(
            splits
        )
    )

    try:

        connection.execute(
            "BEGIN IMMEDIATE"
        )

        cursor = connection.execute(
            """
            INSERT INTO dataset_versions (
                name,
                seed,
                train_ratio,
                validation_ratio,
                test_ratio,
                total_entries,
                train_count,
                validation_count,
                test_count,
                corpus_hash,
                generated_by,
                generated_at,
                created_at,
                updated_at
            )
            VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            )
            """,
            (
                dataset_name,
                seed,
                train_ratio,
                validation_ratio,
                test_ratio,

                statistics[
                    "total"
                ],

                statistics[
                    "train"
                ],

                statistics[
                    "validation"
                ],

                statistics[
                    "test"
                ],

                corpus_hash,

                source_version.get(
                    "generated_by"
                ),

                now,
                now,
                now,
            ),
        )

        new_dataset_version_id = int(
            cursor.lastrowid
        )

        inserted_corpus_entries = 0
        inserted_split_entries = 0

        for split_name in [
            "train",
            "validation",
            "test",
        ]:

            for entry in splits[
                split_name
            ]:

                corpus_cursor = (
                    connection.execute(
                        """
                        INSERT INTO corpus_entries (
                            external_id,
                            idx,
                            ar_td_latin,
                            fr,
                            status,
                            domain,
                            register,
                            quality_score,
                            issues,
                            suggestions,
                            source,
                            source_type,
                            created_by,
                            validated_by,
                            validated_at,
                            created_at,
                            updated_at
                        )
                        VALUES (
                            ?, ?, ?, ?, ?, ?, ?, ?, ?,
                            ?, ?, ?, ?, ?, ?, ?, ?
                        )
                        """,
                        (
                            entry[
                                "external_id"
                            ],

                            entry[
                                "idx"
                            ],

                            entry[
                                "ar_td_latin"
                            ],

                            entry[
                                "fr"
                            ],

                            entry[
                                "status"
                            ],

                            entry[
                                "domain"
                            ],

                            entry[
                                "register"
                            ],

                            entry[
                                "quality_score"
                            ],

                            entry[
                                "issues"
                            ],

                            entry[
                                "suggestions"
                            ],

                            entry[
                                "source"
                            ],

                            entry[
                                "source_type"
                            ],

                            entry[
                                "created_by"
                            ],

                            entry[
                                "validated_by"
                            ],

                            entry[
                                "validated_at"
                            ],

                            now,
                            now,
                        ),
                    )
                )

                new_corpus_entry_id = int(
                    corpus_cursor.lastrowid
                )

                inserted_corpus_entries += 1

                connection.execute(
                    """
                    INSERT INTO dataset_split_entries (
                        dataset_version_id,
                        corpus_entry_id,
                        split,
                        created_at,
                        updated_at
                    )
                    VALUES (?, ?, ?, ?, ?)
                    """,
                    (
                        new_dataset_version_id,
                        new_corpus_entry_id,
                        split_name,
                        now,
                        now,
                    ),
                )

                inserted_split_entries += 1

        if (
            inserted_corpus_entries
            != statistics[
                "total"
            ]
        ):
            raise RuntimeError(
                "Nombre inattendu d'entrées corpus "
                "créées pendant le commit."
            )

        if (
            inserted_split_entries
            != statistics[
                "total"
            ]
        ):
            raise RuntimeError(
                "Nombre inattendu d'entrées de split "
                "créées pendant le commit."
            )

        connection.commit()

        return (
            new_dataset_version_id
        )

    except Exception:

        connection.rollback()

        raise


# =============================================================================
# Main
# =============================================================================

def main() -> None:

    args = parse_args()

    validate_ratios(
        args.train_ratio,
        args.validation_ratio,
        args.test_ratio,
    )

    validate_ratio_tolerance(
        args.ratio_tolerance
    )

    database_path = Path(
        args.db_path
    )

    if not database_path.exists():

        raise FileNotFoundError(
            f"Base SQLite introuvable : "
            f"{database_path}"
        )

    decisions = load_decisions(
        args.decisions
    )

    connection = sqlite3.connect(
        str(
            database_path
        )
    )

    connection.row_factory = (
        sqlite3.Row
    )

    try:

        (
            source_version,
            source_entries,
        ) = load_source_dataset(
            connection,
            args.source_dataset_version_id,
        )

        (
            prepared_entries,
            preparation_stats,
        ) = prepare_entries(
            source_entries,
            decisions,
            args.source_dataset_version_id,
        )

        groups = (
            group_entries_by_source(
                prepared_entries
            )
        )

        splits = (
            assign_grouped_splits(
                groups=groups,

                seed=args.seed,

                train_ratio=
                    args.train_ratio,

                validation_ratio=
                    args.validation_ratio,

                test_ratio=
                    args.test_ratio,
            )
        )

        # -----------------------------------------------------------------
        # Contrôle scientifique des splits.
        # -----------------------------------------------------------------

        validate_no_source_overlap(
            splits
        )

        statistics = (
            calculate_statistics(
                splits
            )
        )

        validate_split_ratios(
            statistics=
                statistics,

            requested_train=
                args.train_ratio,

            requested_validation=
                args.validation_ratio,

            requested_test=
                args.test_ratio,

            tolerance=
                args.ratio_tolerance,
        )

        corpus_hash = (
            calculate_corpus_hash(
                splits
            )
        )

        generated_name = (
            args.name
            or (
                "KÉLOU-V3-"
                + datetime.now(
                    timezone.utc
                ).strftime(
                    "%Y%m%d-%H%M%S"
                )
            )
        )

        # =================================================================
        # Rapport
        # =================================================================

        print()
        print("=" * 76)
        print(
            "KÉLOU — CONSTRUCTION DATASET V3"
        )
        print("=" * 76)

        print(
            f"Mode                       : "
            f"{'COMMIT' if args.commit else 'DRY-RUN'}"
        )

        print(
            f"Dataset source             : "
            f"#{args.source_dataset_version_id} "
            f"{source_version['name']}"
        )

        print(
            f"Nom prévu                  : "
            f"{generated_name}"
        )

        print(
            f"Seed                       : "
            f"{args.seed}"
        )

        print(
            f"Tolérance ratios           : "
            f"{args.ratio_tolerance:.4f}"
        )

        print()
        print("NORMALISATION")
        print("-" * 76)

        print(
            f"Entrées V2                 : "
            f"{len(source_entries)}"
        )

        print(
            f"Entrées V3 préparées       : "
            f"{len(prepared_entries)}"
        )

        print(
            f"Sources uniques normalisées: "
            f"{statistics['unique_sources']}"
        )

        print(
            f"Groupes de sources         : "
            f"{len(groups)}"
        )

        print(
            f"Auto-safe appliqués        : "
            f"{preparation_stats['auto_safe_applied']}"
        )

        print(
            f"Décisions humaines appliquées : "
            f"{preparation_stats['human_decisions_applied']}"
        )

        print(
            f"Cas non résolus conservés  : "
            f"{preparation_stats['unresolved_preserved']}"
        )

        print(
            f"Sans décision particulière : "
            f"{preparation_stats['no_decision_required']}"
        )

        print(
            f"Sources vides écartées     : "
            f"{preparation_stats['empty_source_removed']}"
        )

        print(
            f"Cibles vides écartées      : "
            f"{preparation_stats['empty_target_removed']}"
        )

        print()
        print("NOUVEAUX SPLITS GROUPÉS")
        print("-" * 76)

        print(
            f"Train                      : "
            f"{statistics['train']} "
            f"("
            f"{statistics['train_ratio'] * 100:.2f} %"
            f")"
        )

        print(
            f"Validation                 : "
            f"{statistics['validation']} "
            f"("
            f"{statistics['validation_ratio'] * 100:.2f} %"
            f")"
        )

        print(
            f"Test                       : "
            f"{statistics['test']} "
            f"("
            f"{statistics['test_ratio'] * 100:.2f} %"
            f")"
        )

        print(
            f"Total                      : "
            f"{statistics['total']}"
        )

        print()
        print("OBJECTIFS")
        print("-" * 76)

        print(
            f"Train cible                : "
            f"{args.train_ratio * 100:.2f} %"
        )

        print(
            f"Validation cible           : "
            f"{args.validation_ratio * 100:.2f} %"
        )

        print(
            f"Test cible                 : "
            f"{args.test_ratio * 100:.2f} %"
        )

        print()
        print("INTÉGRITÉ")
        print("-" * 76)

        print(
            "Chevauchement des sources : 0"
        )

        print(
            "Validation des proportions : OK"
        )

        print(
            f"SHA-256 corpus             : "
            f"{corpus_hash}"
        )

        # =================================================================
        # Dry-run / Commit
        # =================================================================

        if not args.commit:

            print()
            print(
                "DRY-RUN TERMINÉ : "
                "aucune écriture dans SQLite."
            )

            print()
            print(
                "Aucun corpus_entry, dataset_version "
                "ou dataset_split_entry n'a été créé."
            )

            print()
            print(
                "Pour créer réellement V3 après validation :"
            )

            print(
                "python -m training.build_dataset_v3 "
                "--source-dataset-version-id "
                f"{args.source_dataset_version_id} "
                "--name "
                "\"KÉLOU-V3-CLEAN\" "
                "--commit"
            )

        else:

            new_dataset_version_id = (
                commit_dataset(
                    connection,

                    source_version=
                        source_version,

                    splits=
                        splits,

                    dataset_name=
                        generated_name,

                    corpus_hash=
                        corpus_hash,

                    seed=
                        args.seed,

                    train_ratio=
                        args.train_ratio,

                    validation_ratio=
                        args.validation_ratio,

                    test_ratio=
                        args.test_ratio,
                )
            )

            print()
            print(
                "DATASET V3 CRÉÉ AVEC SUCCÈS"
            )

            print(
                f"Nouvel ID                  : "
                f"{new_dataset_version_id}"
            )

            print(
                f"Nom                        : "
                f"{generated_name}"
            )

            print(
                f"Nombre d'entrées           : "
                f"{statistics['total']}"
            )

            print(
                "Dataset V2                 : "
                "inchangé"
            )

        print("=" * 76)

    finally:

        connection.close()


if __name__ == "__main__":
    main()