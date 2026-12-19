from __future__ import annotations

import argparse
import csv
import random
from pathlib import Path


SYSTEMS = {
    "word": "old_translation",
    "bpe_greedy": "bpe_greedy_translation",
    "bpe_beam": "bpe_beam_translation",
}


def parse_args():
    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — évaluation humaine aveugle "
            "avec ordre aléatoire des modèles."
        )
    )

    parser.add_argument(
        "--input",
        default=(
            "training/output/"
            "human_eval_v4_word_bpe_beam.csv"
        ),
    )

    parser.add_argument(
        "--output",
        default=(
            "training/output/"
            "human_eval_v4_blind.csv"
        ),
    )

    parser.add_argument(
        "--seed",
        type=int,
        default=2026,
    )

    return parser.parse_args()


def main():
    args = parse_args()

    input_path = Path(
        args.input
    ).expanduser().resolve()

    output_path = Path(
        args.output
    ).expanduser().resolve()

    if not input_path.exists():
        raise FileNotFoundError(
            f"Fichier introuvable : {input_path}"
        )

    with input_path.open(
        "r",
        encoding="utf-8-sig",
        newline="",
    ) as file:

        reader = csv.DictReader(file)
        rows = list(reader)

    if not rows:
        raise RuntimeError(
            "Aucune ligne trouvée."
        )

    rng = random.Random(
        args.seed
    )

    output_rows = []

    system_names = list(
        SYSTEMS.keys()
    )

    for index, row in enumerate(
        rows,
        start=1,
    ):
        shuffled = (
            system_names.copy()
        )

        rng.shuffle(
            shuffled
        )

        system_a = shuffled[0]
        system_b = shuffled[1]
        system_c = shuffled[2]

        output_rows.append(
            {
                "evaluation_id":
                    index,

                "corpus_entry_id":
                    row.get(
                        "corpus_entry_id",
                        "",
                    ),

                "length_category":
                    row.get(
                        "length_category",
                        "",
                    ),

                "source":
                    row.get(
                        "source",
                        "",
                    ),

                "reference_fr":
                    row.get(
                        "reference_fr",
                        "",
                    ),

                # =============================================
                # Traductions présentées anonymement
                # =============================================

                "translation_A":
                    row.get(
                        SYSTEMS[
                            system_a
                        ],
                        "",
                    ),

                "translation_B":
                    row.get(
                        SYSTEMS[
                            system_b
                        ],
                        "",
                    ),

                "translation_C":
                    row.get(
                        SYSTEMS[
                            system_c
                        ],
                        "",
                    ),

                # =============================================
                # Correspondance secrète
                # =============================================

                "real_system_A":
                    system_a,

                "real_system_B":
                    system_b,

                "real_system_C":
                    system_c,

                # =============================================
                # Notes humaines
                # =============================================

                "adequacy_A":
                    "",

                "fluency_A":
                    "",

                "adequacy_B":
                    "",

                "fluency_B":
                    "",

                "adequacy_C":
                    "",

                "fluency_C":
                    "",

                "best_translation":
                    "",

                "comment":
                    "",
            }
        )

    output_path.parent.mkdir(
        parents=True,
        exist_ok=True,
    )

    fieldnames = list(
        output_rows[0].keys()
    )

    with output_path.open(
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
            output_rows
        )

    # =========================================================
    # Vérification des permutations
    # =========================================================

    permutations = {}

    for row in output_rows:

        permutation = (
            row["real_system_A"],
            row["real_system_B"],
            row["real_system_C"],
        )

        permutations[
            permutation
        ] = (
            permutations.get(
                permutation,
                0,
            )
            + 1
        )

    print("=" * 90)
    print(
        "KÉLOU — DATASET D'ÉVALUATION "
        "AVEUGLE GÉNÉRÉ"
    )
    print("=" * 90)

    print(
        "Phrases :",
        len(
            output_rows
        ),
    )

    print(
        "Seed    :",
        args.seed,
    )

    print()
    print(
        "RÉPARTITION DES COMBINAISONS"
    )

    print("-" * 90)

    for permutation, count in sorted(
        permutations.items()
    ):

        print(
            f"{permutation} : "
            f"{count}"
        )

    print()
    print(
        "Nombre de permutations utilisées :",
        len(
            permutations
        ),
        "/ 6",
    )

    print()

    print(
        "Fichier :",
        output_path,
    )

    print("=" * 90)


if __name__ == "__main__":
    main()