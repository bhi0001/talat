from __future__ import annotations

import argparse
import csv
import json
import random
import sqlite3
import subprocess
import sys

from collections import defaultdict
from pathlib import Path

from training.dataset import DEFAULT_DB_PATH


# =============================================================================
# Arguments
# =============================================================================

def parse_args():

    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — construction d'un jeu "
            "d'évaluation humaine comparative "
            "WORD vs BPE greedy vs BPE beam."
        )
    )

    parser.add_argument(
        "--dataset-version-id",
        type=int,
        default=4,
    )

    parser.add_argument(
        "--db-path",
        type=Path,
        default=DEFAULT_DB_PATH,
    )

    parser.add_argument(
        "--old-model-dir",
        type=Path,
        default=Path(
            "training/output/model_6"
        ),
    )

    parser.add_argument(
        "--new-model-dir",
        type=Path,
        default=Path(
            "training/output/"
            "transformer_v4_bpe_20e"
        ),
    )

    parser.add_argument(
        "--sample-size",
        type=int,
        default=60,
    )

    parser.add_argument(
        "--seed",
        type=int,
        default=2026,
    )

    parser.add_argument(
        "--beam-size",
        type=int,
        default=5,
    )

    parser.add_argument(
        "--length-penalty",
        type=float,
        default=0.8,
    )

    parser.add_argument(
        "--no-repeat-ngram-size",
        type=int,
        default=3,
    )

    parser.add_argument(
        "--output",
        type=Path,
        default=Path(
            "training/output/"
            "human_eval_v4_word_bpe_beam.csv"
        ),
    )

    return parser.parse_args()


# =============================================================================
# Chargement du dataset
# =============================================================================

def load_entries(
    database_path: Path,
    dataset_version_id: int,
):

    database_path = (
        Path(database_path)
        .expanduser()
        .resolve()
    )

    if not database_path.is_file():

        raise FileNotFoundError(
            f"Base SQLite introuvable : "
            f"{database_path}"
        )

    connection = sqlite3.connect(
        str(database_path)
    )

    connection.row_factory = (
        sqlite3.Row
    )

    try:

        rows = connection.execute(
            """
            SELECT
                dse.corpus_entry_id,
                dse.split,
                ce.ar_td_latin,
                ce.fr,
                ce.domain,
                ce.register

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

    finally:

        connection.close()

    entries = []

    for row in rows:

        source = (
            str(
                row["ar_td_latin"]
                or ""
            )
            .strip()
        )

        target = (
            str(
                row["fr"]
                or ""
            )
            .strip()
        )

        if not source or not target:
            continue

        token_count = len(
            source.split()
        )

        if token_count <= 3:

            length_category = (
                "short"
            )

        elif token_count <= 7:

            length_category = (
                "medium"
            )

        else:

            length_category = (
                "long"
            )

        entries.append(
            {
                "corpus_entry_id":
                    int(
                        row[
                            "corpus_entry_id"
                        ]
                    ),

                "split":
                    row[
                        "split"
                    ],

                "source":
                    source,

                "reference_fr":
                    target,

                "domain":
                    row[
                        "domain"
                    ]
                    or "non_classe",

                "register":
                    row[
                        "register"
                    ]
                    or "general",

                "source_token_count":
                    token_count,

                "length_category":
                    length_category,
            }
        )

    return entries


# =============================================================================
# Échantillonnage équilibré
# =============================================================================

def build_balanced_sample(
    entries,
    sample_size: int,
    seed: int,
):

    if sample_size < 1:

        raise ValueError(
            "--sample-size doit être supérieur à zéro."
        )

    rng = random.Random(
        seed
    )

    groups = defaultdict(
        list
    )

    for entry in entries:

        groups[
            entry[
                "length_category"
            ]
        ].append(
            entry
        )

    categories = [
        "short",
        "medium",
        "long",
    ]

    base = (
        sample_size
        // len(categories)
    )

    remainder = (
        sample_size
        % len(categories)
    )

    selected = []

    for index, category in enumerate(
        categories
    ):

        wanted = (
            base
            + (
                1
                if index < remainder
                else 0
            )
        )

        candidates = list(
            groups[
                category
            ]
        )

        rng.shuffle(
            candidates
        )

        selected.extend(
            candidates[
                :wanted
            ]
        )

    # -------------------------------------------------------------------------
    # Complément si une catégorie ne dispose pas d'assez d'éléments.
    # -------------------------------------------------------------------------

    if len(selected) < sample_size:

        selected_ids = {
            entry[
                "corpus_entry_id"
            ]
            for entry
            in selected
        }

        remaining = [
            entry
            for entry
            in entries

            if (
                entry[
                    "corpus_entry_id"
                ]
                not in selected_ids
            )
        ]

        rng.shuffle(
            remaining
        )

        missing = (
            sample_size
            - len(selected)
        )

        selected.extend(
            remaining[
                :missing
            ]
        )

    rng.shuffle(
        selected
    )

    return selected[
        :sample_size
    ]


# =============================================================================
# Inférence
# =============================================================================

def run_inference(
    model_dir: Path,
    text: str,
    *,
    decoding: str = "greedy",
    beam_size: int = 5,
    length_penalty: float = 0.8,
    no_repeat_ngram_size: int = 3,
):

    command = [
        sys.executable,
        "-m",
        "training.inference",

        "--model-dir",
        str(
            model_dir
        ),

        "--text",
        text,

        "--decoding",
        decoding,

        "--json-only",
    ]

    if decoding == "beam":

        command.extend(
            [
                "--beam-size",
                str(
                    beam_size
                ),

                "--length-penalty",
                str(
                    length_penalty
                ),

                "--no-repeat-ngram-size",
                str(
                    no_repeat_ngram_size
                ),
            ]
        )

    completed = subprocess.run(
        command,
        capture_output=True,
        text=True,
    )

    stdout = (
        completed.stdout
        .strip()
    )

    stderr = (
        completed.stderr
        .strip()
    )

    if completed.returncode != 0:

        return {
            "success":
                False,

            "translation":
                "",

            "error":
                stderr
                or stdout,

            "decoding":
                decoding,
        }

    try:

        result = json.loads(
            stdout
        )

    except json.JSONDecodeError:

        return {
            "success":
                False,

            "translation":
                "",

            "error":
                (
                    "Sortie JSON invalide : "
                    + stdout
                ),

            "decoding":
                decoding,
        }

    return result


# =============================================================================
# Main
# =============================================================================

def main():

    args = parse_args()

    if args.beam_size < 1:

        raise ValueError(
            "--beam-size doit être "
            "supérieur ou égal à 1."
        )

    if args.length_penalty < 0:

        raise ValueError(
            "--length-penalty doit être "
            "supérieur ou égal à 0."
        )

    if args.no_repeat_ngram_size < 0:

        raise ValueError(
            "--no-repeat-ngram-size doit être "
            "supérieur ou égal à 0."
        )

    if not args.old_model_dir.exists():

        raise FileNotFoundError(
            "Ancien modèle introuvable : "
            f"{args.old_model_dir}"
        )

    if not args.new_model_dir.exists():

        raise FileNotFoundError(
            "Nouveau modèle introuvable : "
            f"{args.new_model_dir}"
        )

    entries = load_entries(
        database_path=
            args.db_path,

        dataset_version_id=
            args.dataset_version_id,
    )

    if not entries:

        raise RuntimeError(
            "Aucune entrée disponible."
        )

    sample = build_balanced_sample(
        entries=entries,

        sample_size=
            args.sample_size,

        seed=
            args.seed,
    )

    args.output.parent.mkdir(
        parents=True,
        exist_ok=True,
    )

    rows = []

    print(
        "=" * 100
    )

    print(
        "KÉLOU — JEU D'ÉVALUATION HUMAINE "
        "WORD vs BPE GREEDY vs BPE BEAM"
    )

    print(
        "=" * 100
    )

    print(
        "Dataset              :",
        args.dataset_version_id,
    )

    print(
        "Échantillon          :",
        len(sample),
    )

    print(
        "Beam size            :",
        args.beam_size,
    )

    print(
        "Length penalty       :",
        args.length_penalty,
    )

    print(
        "No-repeat ngram size :",
        args.no_repeat_ngram_size,
    )

    print()

    for index, entry in enumerate(
        sample,
        start=1,
    ):

        print(
            f"[{index:02d}/"
            f"{len(sample):02d}] "
            f"{entry['source']}"
        )

        # =====================================================================
        # Ancien modèle WORD
        # =====================================================================

        old_result = run_inference(
            args.old_model_dir,

            entry[
                "source"
            ],

            decoding="greedy",
        )

        # =====================================================================
        # Nouveau modèle BPE — greedy
        # =====================================================================

        bpe_greedy_result = (
            run_inference(
                args.new_model_dir,

                entry[
                    "source"
                ],

                decoding="greedy",
            )
        )

        # =====================================================================
        # Nouveau modèle BPE — beam
        # =====================================================================

        bpe_beam_result = (
            run_inference(
                args.new_model_dir,

                entry[
                    "source"
                ],

                decoding="beam",

                beam_size=
                    args.beam_size,

                length_penalty=
                    args.length_penalty,

                no_repeat_ngram_size=
                    args.no_repeat_ngram_size,
            )
        )

        row = {
            "evaluation_id":
                index,

            "corpus_entry_id":
                entry[
                    "corpus_entry_id"
                ],

            "split":
                entry[
                    "split"
                ],

            "domain":
                entry[
                    "domain"
                ],

            "register":
                entry[
                    "register"
                ],

            "length_category":
                entry[
                    "length_category"
                ],

            "source_token_count":
                entry[
                    "source_token_count"
                ],

            "source":
                entry[
                    "source"
                ],

            "reference_fr":
                entry[
                    "reference_fr"
                ],

            # -----------------------------------------------------------------
            # Traductions
            # -----------------------------------------------------------------

            "old_translation":
                old_result.get(
                    "translation",
                    "",
                ),

            "bpe_greedy_translation":
                bpe_greedy_result.get(
                    "translation",
                    "",
                ),

            "bpe_beam_translation":
                bpe_beam_result.get(
                    "translation",
                    "",
                ),

            # -----------------------------------------------------------------
            # État d'exécution
            # -----------------------------------------------------------------

            "old_success":
                (
                    "yes"
                    if old_result.get(
                        "success"
                    )
                    else "no"
                ),

            "bpe_greedy_success":
                (
                    "yes"
                    if bpe_greedy_result.get(
                        "success"
                    )
                    else "no"
                ),

            "bpe_beam_success":
                (
                    "yes"
                    if bpe_beam_result.get(
                        "success"
                    )
                    else "no"
                ),

            "old_error":
                old_result.get(
                    "error",
                    "",
                ),

            "bpe_greedy_error":
                bpe_greedy_result.get(
                    "error",
                    "",
                ),

            "bpe_beam_error":
                bpe_beam_result.get(
                    "error",
                    "",
                ),

            # -----------------------------------------------------------------
            # Temps
            # -----------------------------------------------------------------

            "old_duration_seconds":
                old_result.get(
                    "inference_duration_seconds",
                    "",
                ),

            "bpe_greedy_duration_seconds":
                bpe_greedy_result.get(
                    "inference_duration_seconds",
                    "",
                ),

            "bpe_beam_duration_seconds":
                bpe_beam_result.get(
                    "inference_duration_seconds",
                    "",
                ),

            # -----------------------------------------------------------------
            # Informations BPE / Beam
            # -----------------------------------------------------------------

            "bpe_source_pieces":
                " | ".join(
                    bpe_greedy_result.get(
                        "source_pieces",
                        [],
                    )
                ),

            "bpe_beam_generated_token_count":
                bpe_beam_result.get(
                    "generated_token_count",
                    "",
                ),

            "beam_size":
                args.beam_size,

            "length_penalty":
                args.length_penalty,

            "no_repeat_ngram_size":
                args.no_repeat_ngram_size,

            # -----------------------------------------------------------------
            # Évaluation humaine : adéquation
            # -----------------------------------------------------------------

            "adequacy_old_1_5":
                "",

            "adequacy_bpe_greedy_1_5":
                "",

            "adequacy_bpe_beam_1_5":
                "",

            # -----------------------------------------------------------------
            # Évaluation humaine : fluidité
            # -----------------------------------------------------------------

            "fluency_old_1_5":
                "",

            "fluency_bpe_greedy_1_5":
                "",

            "fluency_bpe_beam_1_5":
                "",

            # -----------------------------------------------------------------
            # Verdict
            # -----------------------------------------------------------------

            "best_model":
                "",

            "comment":
                "",
        }

        rows.append(
            row
        )

    if not rows:

        raise RuntimeError(
            "Aucune ligne d'évaluation générée."
        )

    fieldnames = list(
        rows[0].keys()
    )

    with args.output.open(
        "w",
        encoding="utf-8-sig",
        newline="",
    ) as file:

        writer = csv.DictWriter(
            file,
            fieldnames=fieldnames,
        )

        writer.writeheader()

        writer.writerows(
            rows
        )

    # =========================================================================
    # Statistiques
    # =========================================================================

    counts = defaultdict(
        int
    )

    success_counts = defaultdict(
        int
    )

    for row in rows:

        counts[
            row[
                "length_category"
            ]
        ] += 1

        if row[
            "old_success"
        ] == "yes":

            success_counts[
                "old"
            ] += 1

        if row[
            "bpe_greedy_success"
        ] == "yes":

            success_counts[
                "bpe_greedy"
            ] += 1

        if row[
            "bpe_beam_success"
        ] == "yes":

            success_counts[
                "bpe_beam"
            ] += 1

    print()

    print(
        "=" * 100
    )

    print(
        "JEU D'ÉVALUATION CRÉÉ"
    )

    print(
        "=" * 100
    )

    print(
        "Court               :",
        counts[
            "short"
        ],
    )

    print(
        "Moyen               :",
        counts[
            "medium"
        ],
    )

    print(
        "Long                :",
        counts[
            "long"
        ],
    )

    print(
        "Total               :",
        len(rows),
    )

    print()

    print(
        "WORD succès         :",
        success_counts[
            "old"
        ],
        "/",
        len(rows),
    )

    print(
        "BPE greedy succès   :",
        success_counts[
            "bpe_greedy"
        ],
        "/",
        len(rows),
    )

    print(
        "BPE beam succès     :",
        success_counts[
            "bpe_beam"
        ],
        "/",
        len(rows),
    )

    print()

    print(
        "Fichier             :",
        args.output,
    )

    print(
        "=" * 100
    )


if __name__ == "__main__":

    main()