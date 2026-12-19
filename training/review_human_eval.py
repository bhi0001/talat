from __future__ import annotations

import argparse
import csv
from pathlib import Path


SYSTEMS = [
    (
        "WORD / Greedy",
        "old_translation",
        "word_adequacy",
        "word_fluency",
    ),
    (
        "BPE / Greedy",
        "bpe_greedy_translation",
        "bpe_greedy_adequacy",
        "bpe_greedy_fluency",
    ),
    (
        "BPE / Beam",
        "bpe_beam_translation",
        "bpe_beam_adequacy",
        "bpe_beam_fluency",
    ),
]


def parse_args():

    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — saisie interactive "
            "des évaluations humaines."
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
        "--start",
        type=int,
        default=1,
        help="Numéro de ligne d'évaluation de départ.",
    )

    return parser.parse_args()


def ask_score(
    label: str,
) -> str:

    while True:

        value = input(
            f"{label} [1-5, Entrée=ignorer] : "
        ).strip()

        if value == "":
            return ""

        try:
            score = int(value)

        except ValueError:
            print(
                "Valeur invalide. "
                "Entre un nombre de 1 à 5."
            )
            continue

        if 1 <= score <= 5:
            return str(score)

        print(
            "La note doit être comprise "
            "entre 1 et 5."
        )


def save_rows(
    path: Path,
    rows,
    fieldnames,
):

    with path.open(
        "w",
        encoding="utf-8-sig",
        newline="",
    ) as file:

        writer = csv.DictWriter(
            file,
            fieldnames=fieldnames,
        )

        writer.writeheader()
        writer.writerows(rows)


def main():

    args = parse_args()

    path = (
        Path(args.input)
        .expanduser()
        .resolve()
    )

    if not path.exists():
        raise FileNotFoundError(
            f"Fichier introuvable : {path}"
        )

    with path.open(
        "r",
        encoding="utf-8-sig",
        newline="",
    ) as file:

        reader = csv.DictReader(file)

        rows = list(reader)

        fieldnames = list(
            reader.fieldnames or []
        )

    if not rows:
        raise RuntimeError(
            "Le fichier ne contient aucune ligne."
        )

    start_index = max(
        args.start - 1,
        0,
    )

    print("=" * 100)
    print("KÉLOU — ÉVALUATION HUMAINE INTERACTIVE")
    print("=" * 100)
    print(
        "Barème : 1 = très mauvais, "
        "5 = excellent"
    )
    print(
        "Ctrl+C permet d'arrêter. "
        "Les lignes déjà validées restent sauvegardées."
    )
    print("=" * 100)

    try:

        for index in range(
            start_index,
            len(rows),
        ):

            row = rows[index]

            print()
            print("=" * 100)
            print(
                f"ÉVALUATION "
                f"{index + 1}/{len(rows)}"
            )
            print("=" * 100)

            print(
                "CATÉGORIE :",
                row.get(
                    "length_category",
                    "",
                ),
            )

            print(
                "SOURCE    :",
                row.get(
                    "source",
                    "",
                ),
            )

            print(
                "RÉFÉRENCE :",
                row.get(
                    "reference_fr",
                    "",
                ),
            )

            for (
                label,
                translation_column,
                adequacy_column,
                fluency_column,
            ) in SYSTEMS:

                print()
                print("-" * 100)
                print(label)
                print("-" * 100)

                print(
                    row.get(
                        translation_column,
                        "",
                    )
                )

                current_adequacy = (
                    row.get(
                        adequacy_column,
                        "",
                    ).strip()
                )

                current_fluency = (
                    row.get(
                        fluency_column,
                        "",
                    ).strip()
                )

                if current_adequacy:
                    print(
                        "Adéquation actuelle :",
                        current_adequacy,
                    )

                if current_fluency:
                    print(
                        "Fluidité actuelle   :",
                        current_fluency,
                    )

                adequacy = ask_score(
                    "Adéquation"
                )

                fluency = ask_score(
                    "Fluidité"
                )

                if adequacy:
                    row[
                        adequacy_column
                    ] = adequacy

                if fluency:
                    row[
                        fluency_column
                    ] = fluency

            save_rows(
                path,
                rows,
                fieldnames,
            )

            print()
            print(
                "✓ Évaluation sauvegardée."
            )

    except KeyboardInterrupt:

        save_rows(
            path,
            rows,
            fieldnames,
        )

        print()
        print()
        print(
            "Évaluation interrompue."
        )

        print(
            "Les notes saisies ont été sauvegardées."
        )

        return

    print()
    print("=" * 100)
    print(
        "ÉVALUATION DES 60 PHRASES TERMINÉE"
    )
    print("=" * 100)

    print(
        "Fichier :",
        path,
    )


if __name__ == "__main__":
    main()