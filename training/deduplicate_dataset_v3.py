from __future__ import annotations

import argparse
import hashlib
import sqlite3

from collections import defaultdict
from datetime import datetime, timezone
from pathlib import Path
from typing import Any

from training.dataset import DEFAULT_DB_PATH


# =============================================================================
# Arguments
# =============================================================================

def parse_args() -> argparse.Namespace:

    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — déduplication contrôlée d'un dataset "
            "sans modifier la version source."
        )
    )

    parser.add_argument(
        "--source-dataset-version-id",
        type=int,
        default=3,
        help=(
            "Dataset source à dédupliquer. "
            "Par défaut : 3 (KÉLOU-V3-CLEAN)."
        ),
    )

    parser.add_argument(
        "--db-path",
        type=Path,
        default=DEFAULT_DB_PATH,
        help="Chemin vers la base SQLite KÉLOU.",
    )

    parser.add_argument(
        "--name",
        type=str,
        default="KÉLOU-V3.1-DEDUP",
        help="Nom de la nouvelle version.",
    )

    parser.add_argument(
        "--commit",
        action="store_true",
        help=(
            "Crée réellement la nouvelle version. "
            "Sans cette option : DRY-RUN."
        ),
    )

    return parser.parse_args()


# =============================================================================
# Normalisation utilisée uniquement pour identifier les doublons
# =============================================================================

def normalize_key_text(
    text: str,
) -> str:

    return " ".join(
        str(text or "")
        .strip()
        .split()
    )


# =============================================================================
# Chargement de la version source
# =============================================================================

def load_dataset(
    connection: sqlite3.Connection,
    dataset_version_id: int,
) -> tuple[
    dict[str, Any],
    list[dict[str, Any]],
]:

    version = connection.execute(
        """
        SELECT *
        FROM dataset_versions
        WHERE id = ?
        """,
        (
            dataset_version_id,
        ),
    ).fetchone()

    if version is None:

        raise RuntimeError(
            f"Dataset version #{dataset_version_id} introuvable."
        )

    rows = connection.execute(
        """
        SELECT
            dse.id AS split_entry_id,
            dse.dataset_version_id,
            dse.corpus_entry_id,
            dse.split,

            ce.ar_td_latin,
            ce.fr,
            ce.external_id,
            ce.source,
            ce.source_type

        FROM dataset_split_entries AS dse

        INNER JOIN corpus_entries AS ce
            ON ce.id = dse.corpus_entry_id

        WHERE dse.dataset_version_id = ?

        ORDER BY
            CASE dse.split
                WHEN 'train' THEN 1
                WHEN 'validation' THEN 2
                WHEN 'test' THEN 3
                ELSE 4
            END,
            dse.id ASC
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
            "Le dataset source est vide."
        )

    return (
        dict(version),
        entries,
    )


# =============================================================================
# Déduplication
# =============================================================================

def deduplicate_entries(
    entries: list[dict[str, Any]],
) -> tuple[
    list[dict[str, Any]],
    list[dict[str, Any]],
]:

    seen = {}

    retained = []
    removed = []

    for entry in entries:

        source = normalize_key_text(
            entry["ar_td_latin"]
        )

        target = normalize_key_text(
            entry["fr"]
        )

        key = (
            source,
            target,
        )

        if key not in seen:

            seen[key] = entry

            retained.append(
                entry
            )

            continue

        original = seen[
            key
        ]

        # -------------------------------------------------------------
        # Sécurité :
        # une paire dupliquée ne doit pas être répartie dans
        # plusieurs splits.
        # -------------------------------------------------------------

        if (
            original["split"]
            != entry["split"]
        ):

            raise RuntimeError(
                "Une paire exacte apparaît dans plusieurs splits : "
                f"{source!r} -> {target!r}. "
                f"Splits : {original['split']} / {entry['split']}."
            )

        removed.append(
            {
                **entry,

                "retained_corpus_entry_id":
                    original[
                        "corpus_entry_id"
                    ],

                "retained_split_entry_id":
                    original[
                        "split_entry_id"
                    ],
            }
        )

    return (
        retained,
        removed,
    )


# =============================================================================
# Statistiques
# =============================================================================

def calculate_statistics(
    entries: list[dict[str, Any]],
) -> dict[str, Any]:

    counts = {
        "train": 0,
        "validation": 0,
        "test": 0,
    }

    sources = {
        "train": set(),
        "validation": set(),
        "test": set(),
    }

    for entry in entries:

        split = entry[
            "split"
        ]

        if split not in counts:

            raise RuntimeError(
                f"Split inattendu : {split}"
            )

        counts[
            split
        ] += 1

        sources[
            split
        ].add(
            normalize_key_text(
                entry[
                    "ar_td_latin"
                ]
            )
        )

    total = sum(
        counts.values()
    )

    if total <= 0:

        raise RuntimeError(
            "Le dataset dédupliqué est vide."
        )

    return {
        "total":
            total,

        "train":
            counts["train"],

        "validation":
            counts["validation"],

        "test":
            counts["test"],

        "train_ratio":
            counts["train"] / total,

        "validation_ratio":
            counts["validation"] / total,

        "test_ratio":
            counts["test"] / total,

        "train_sources":
            sources["train"],

        "validation_sources":
            sources["validation"],

        "test_sources":
            sources["test"],
    }


# =============================================================================
# Validation des sources entre splits
# =============================================================================

def validate_no_source_overlap(
    statistics: dict[str, Any],
) -> None:

    train = statistics[
        "train_sources"
    ]

    validation = statistics[
        "validation_sources"
    ]

    test = statistics[
        "test_sources"
    ]

    train_validation = (
        train
        & validation
    )

    train_test = (
        train
        & test
    )

    validation_test = (
        validation
        & test
    )

    if (
        train_validation
        or train_test
        or validation_test
    ):

        raise RuntimeError(
            "Chevauchement de sources détecté après déduplication. "
            f"Train↔Validation={len(train_validation)}, "
            f"Train↔Test={len(train_test)}, "
            f"Validation↔Test={len(validation_test)}."
        )


# =============================================================================
# Validation qu'il ne reste aucun doublon
# =============================================================================

def validate_no_duplicates(
    entries: list[dict[str, Any]],
) -> None:

    keys = set()

    for entry in entries:

        key = (
            normalize_key_text(
                entry[
                    "ar_td_latin"
                ]
            ),

            normalize_key_text(
                entry[
                    "fr"
                ]
            ),
        )

        if key in keys:

            raise RuntimeError(
                "Un doublon exact subsiste après déduplication : "
                f"{key}"
            )

        keys.add(
            key
        )


# =============================================================================
# Hash scientifique
# =============================================================================

def calculate_corpus_hash(
    entries: list[dict[str, Any]],
) -> str:

    hasher = (
        hashlib.sha256()
    )

    ordered = sorted(
        entries,
        key=lambda entry: (
            entry["split"],
            normalize_key_text(
                entry[
                    "ar_td_latin"
                ]
            ),
            normalize_key_text(
                entry[
                    "fr"
                ]
            ),
            int(
                entry[
                    "corpus_entry_id"
                ]
            ),
        ),
    )

    for entry in ordered:

        payload = (
            f"{entry['split']}\t"
            f"{normalize_key_text(entry['ar_td_latin'])}\t"
            f"{normalize_key_text(entry['fr'])}\n"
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
# Création du Dataset V3.1
# =============================================================================

def commit_dataset(
    connection: sqlite3.Connection,
    *,
    source_version: dict[str, Any],
    retained_entries: list[dict[str, Any]],
    statistics: dict[str, Any],
    dataset_name: str,
    corpus_hash: str,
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
            f"Le dataset '{dataset_name}' existe déjà "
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
            "Une version avec le même corpus_hash existe déjà : "
            f"#{same_hash['id']} {same_hash['name']}."
        )

    now = datetime.now(
        timezone.utc
    ).strftime(
        "%Y-%m-%d %H:%M:%S"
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

                source_version[
                    "seed"
                ],

                statistics[
                    "train_ratio"
                ],

                statistics[
                    "validation_ratio"
                ],

                statistics[
                    "test_ratio"
                ],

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

        new_dataset_id = int(
            cursor.lastrowid
        )

        inserted = 0

        # -------------------------------------------------------------
        # Important :
        # on réutilise les corpus_entries nettoyées de V3.
        #
        # Aucun nouveau texte n'est créé.
        # V3 reste inchangé.
        # -------------------------------------------------------------

        for entry in retained_entries:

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
                    new_dataset_id,

                    entry[
                        "corpus_entry_id"
                    ],

                    entry[
                        "split"
                    ],

                    now,
                    now,
                ),
            )

            inserted += 1

        if (
            inserted
            != statistics[
                "total"
            ]
        ):

            raise RuntimeError(
                "Le nombre de dataset_split_entries créées "
                "est incohérent."
            )

        connection.commit()

        return (
            new_dataset_id
        )

    except Exception:

        connection.rollback()

        raise


# =============================================================================
# Affichage de quelques doublons
# =============================================================================

def print_duplicate_examples(
    removed: list[dict[str, Any]],
    limit: int = 20,
) -> None:

    if not removed:

        print(
            "Aucun doublon exact détecté."
        )

        return

    print()
    print(
        "EXEMPLES DE DOUBLONS SUPPRIMÉS"
    )
    print(
        "-" * 76
    )

    for index, entry in enumerate(
        removed[:limit],
        start=1,
    ):

        print(
            f"[{index}] "
            f"{entry['ar_td_latin']} "
            f"→ {entry['fr']}"
        )

        print(
            "     supprimé corpus_id="
            f"{entry['corpus_entry_id']} "
            "| conservé corpus_id="
            f"{entry['retained_corpus_entry_id']} "
            "| split="
            f"{entry['split']}"
        )


# =============================================================================
# Main
# =============================================================================

def main() -> None:

    args = parse_args()

    database_path = Path(
        args.db_path
    )

    if not database_path.exists():

        raise FileNotFoundError(
            f"Base SQLite introuvable : "
            f"{database_path}"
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
        ) = load_dataset(
            connection,
            args.source_dataset_version_id,
        )

        (
            retained_entries,
            removed_entries,
        ) = deduplicate_entries(
            source_entries
        )

        validate_no_duplicates(
            retained_entries
        )

        statistics = (
            calculate_statistics(
                retained_entries
            )
        )

        validate_no_source_overlap(
            statistics
        )

        corpus_hash = (
            calculate_corpus_hash(
                retained_entries
            )
        )

        # =================================================================
        # Rapport
        # =================================================================

        print()
        print("=" * 76)
        print(
            "KÉLOU — DÉDUPLICATION DATASET V3"
        )
        print("=" * 76)

        print(
            f"Mode                       : "
            f"{'COMMIT' if args.commit else 'DRY-RUN'}"
        )

        print(
            f"Dataset source             : "
            f"#{source_version['id']} "
            f"{source_version['name']}"
        )

        print(
            f"Nouvelle version           : "
            f"{args.name}"
        )

        print()
        print("DÉDUPLICATION")
        print("-" * 76)

        print(
            f"Entrées source             : "
            f"{len(source_entries)}"
        )

        print(
            f"Entrées conservées         : "
            f"{len(retained_entries)}"
        )

        print(
            f"Occurrences supprimées     : "
            f"{len(removed_entries)}"
        )

        print(
            f"Doublons restants          : 0"
        )

        print()
        print("SPLITS CONSERVÉS")
        print("-" * 76)

        print(
            f"Train                      : "
            f"{statistics['train']} "
            f"({statistics['train_ratio'] * 100:.2f} %)"
        )

        print(
            f"Validation                 : "
            f"{statistics['validation']} "
            f"({statistics['validation_ratio'] * 100:.2f} %)"
        )

        print(
            f"Test                       : "
            f"{statistics['test']} "
            f"({statistics['test_ratio'] * 100:.2f} %)"
        )

        print(
            f"Total                      : "
            f"{statistics['total']}"
        )

        print()
        print("INTÉGRITÉ")
        print("-" * 76)

        print(
            "Chevauchement Train ↔ Validation : 0"
        )

        print(
            "Chevauchement Train ↔ Test       : 0"
        )

        print(
            "Chevauchement Validation ↔ Test  : 0"
        )

        print(
            "Redistribution des sources       : NON"
        )

        print(
            f"SHA-256 corpus                   : "
            f"{corpus_hash}"
        )

        print_duplicate_examples(
            removed_entries
        )

        # =================================================================
        # Commit
        # =================================================================

        if not args.commit:

            print()
            print(
                "DRY-RUN TERMINÉ : "
                "aucune écriture dans SQLite."
            )

            print()
            print(
                "Pour créer réellement V3.1 :"
            )

            print(
                "python -m training.deduplicate_dataset_v3 "
                "--source-dataset-version-id "
                f"{args.source_dataset_version_id} "
                f'--name "{args.name}" '
                "--commit"
            )

        else:

            new_dataset_id = (
                commit_dataset(
                    connection,

                    source_version=
                        source_version,

                    retained_entries=
                        retained_entries,

                    statistics=
                        statistics,

                    dataset_name=
                        args.name,

                    corpus_hash=
                        corpus_hash,
                )
            )

            print()
            print(
                "DATASET DÉDUPLIQUÉ CRÉÉ AVEC SUCCÈS"
            )

            print(
                f"Nouvel ID                  : "
                f"{new_dataset_id}"
            )

            print(
                f"Nom                        : "
                f"{args.name}"
            )

            print(
                f"Entrées                    : "
                f"{statistics['total']}"
            )

            print(
                f"Version source #{source_version['id']}       : "
                "inchangée"
            )

        print("=" * 76)

    finally:

        connection.close()


if __name__ == "__main__":
    main()