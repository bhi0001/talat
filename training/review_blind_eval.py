from __future__ import annotations

import argparse
import csv
from pathlib import Path


SYSTEM_LABELS = [
    "A",
    "B",
    "C",
]


def parse_args():

    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — évaluation humaine aveugle "
            "avec reprise automatique précise."
        )
    )

    parser.add_argument(
        "--input",
        default=(
            "training/output/"
            "human_eval_v4_blind.csv"
        ),
    )

    parser.add_argument(
        "--start",
        type=int,
        default=None,
        help=(
            "Numéro de phrase de départ. "
            "Si absent : reprise automatique "
            "à la première phrase incomplète."
        ),
    )

    return parser.parse_args()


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

        writer.writerows(
            rows
        )


def valid_score(
    value,
) -> bool:

    value = str(
        value or ""
    ).strip()

    if not value:
        return False

    try:
        score = int(
            value
        )

    except ValueError:
        return False

    return (
        1
        <= score
        <= 5
    )


def system_is_complete(
    row,
    label: str,
) -> bool:

    return (
        valid_score(
            row.get(
                f"adequacy_{label}"
            )
        )
        and
        valid_score(
            row.get(
                f"fluency_{label}"
            )
        )
    )


def row_is_complete(
    row,
) -> bool:

    return all(
        system_is_complete(
            row,
            label,
        )
        for label
        in SYSTEM_LABELS
    )


def first_incomplete_row(
    rows,
) -> int:

    for index, row in enumerate(
        rows
    ):

        if not row_is_complete(
            row
        ):
            return index

    return len(
        rows
    )


def ask_score(
    prompt: str,
    current_value: str = "",
):

    while True:

        current_value = str(
            current_value or ""
        ).strip()

        if current_value:

            message = (
                f"{prompt} "
                f"[1-5, Entrée={current_value}, "
                f"q=quitter] : "
            )

        else:

            message = (
                f"{prompt} "
                "[1-5, q=quitter] : "
            )

        value = input(
            message
        ).strip()

        if value.lower() == "q":

            raise KeyboardInterrupt

        # Entrée = conserver l'ancienne valeur.
        if value == "":

            if valid_score(
                current_value
            ):
                return current_value

            print(
                "Aucune note existante : "
                "saisis une valeur de 1 à 5."
            )

            continue

        try:

            score = int(
                value
            )

        except ValueError:

            print(
                "Valeur invalide. "
                "Saisis 1, 2, 3, 4 ou 5."
            )

            continue

        if (
            1
            <= score
            <= 5
        ):

            return str(
                score
            )

        print(
            "La note doit être comprise "
            "entre 1 et 5."
        )


def calculate_best_translation(
    row,
):

    scores = {}

    for label in SYSTEM_LABELS:

        adequacy = row.get(
            f"adequacy_{label}",
            "",
        )

        fluency = row.get(
            f"fluency_{label}",
            "",
        )

        if not (
            valid_score(
                adequacy
            )
            and
            valid_score(
                fluency
            )
        ):
            continue

        scores[
            label
        ] = (
            float(
                adequacy
            )
            +
            float(
                fluency
            )
        ) / 2.0

    if len(
        scores
    ) != 3:

        return ""

    best_score = max(
        scores.values()
    )

    winners = [
        label
        for label, score
        in scores.items()
        if score == best_score
    ]

    return ",".join(
        winners
    )


def print_scale():

    print(
        "=" * 100
    )

    print(
        "KÉLOU — ÉVALUATION HUMAINE AVEUGLE"
    )

    print(
        "=" * 100
    )

    print(
        "ADÉQUATION = fidélité au sens"
    )

    print(
        "  1 : sens faux"
    )

    print(
        "  2 : quelques éléments corrects"
    )

    print(
        "  3 : sens partiellement correct"
    )

    print(
        "  4 : sens largement correct"
    )

    print(
        "  5 : sens pratiquement complet"
    )

    print()

    print(
        "FLUIDITÉ = qualité du français"
    )

    print(
        "  1 : incompréhensible"
    )

    print(
        "  2 : très maladroit"
    )

    print(
        "  3 : compréhensible mais maladroit"
    )

    print(
        "  4 : bon français"
    )

    print(
        "  5 : français naturel"
    )

    print()

    print(
        "q : quitter proprement"
    )

    print(
        "=" * 100
    )


def main():

    args = parse_args()

    path = (
        Path(
            args.input
        )
        .expanduser()
        .resolve()
    )

    if not path.is_file():

        raise FileNotFoundError(
            f"Fichier introuvable : "
            f"{path}"
        )

    with path.open(
        "r",
        encoding="utf-8-sig",
        newline="",
    ) as file:

        reader = csv.DictReader(
            file
        )

        rows = list(
            reader
        )

        fieldnames = list(
            reader.fieldnames
            or []
        )

    if not rows:

        raise RuntimeError(
            "Le fichier est vide."
        )

    if args.start is None:

        start_index = (
            first_incomplete_row(
                rows
            )
        )

    else:

        start_index = max(
            args.start - 1,
            0,
        )

    if start_index >= len(
        rows
    ):

        print(
            "Toutes les 60 phrases "
            "sont complètement évaluées."
        )

        return

    print_scale()

    try:

        for index in range(
            start_index,
            len(rows),
        ):

            row = rows[
                index
            ]

            # ---------------------------------------------------------
            # Phrase déjà complètement évaluée.
            # ---------------------------------------------------------

            if (
                args.start is None
                and row_is_complete(
                    row
                )
            ):

                continue

            print()

            print(
                "=" * 100
            )

            print(
                f"ÉVALUATION "
                f"{index + 1}/"
                f"{len(rows)}"
            )

            print(
                "=" * 100
            )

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

            for label in SYSTEM_LABELS:

                translation_column = (
                    f"translation_{label}"
                )

                adequacy_column = (
                    f"adequacy_{label}"
                )

                fluency_column = (
                    f"fluency_{label}"
                )

                # -----------------------------------------------------
                # Système déjà complètement noté :
                # on ne le redemande pas.
                # -----------------------------------------------------

                if system_is_complete(
                    row,
                    label,
                ):

                    print()

                    print(
                        "-" * 100
                    )

                    print(
                        f"SYSTÈME {label} "
                        "— DÉJÀ NOTÉ"
                    )

                    print(
                        "-" * 100
                    )

                    print(
                        row.get(
                            translation_column,
                            "",
                        )
                    )

                    print(
                        "Adéquation :",
                        row.get(
                            adequacy_column
                        ),
                    )

                    print(
                        "Fluidité   :",
                        row.get(
                            fluency_column
                        ),
                    )

                    continue

                print()

                print(
                    "-" * 100
                )

                print(
                    f"SYSTÈME {label}"
                )

                print(
                    "-" * 100
                )

                print(
                    row.get(
                        translation_column,
                        "",
                    )
                )

                # =====================================================
                # Adéquation
                # =====================================================

                adequacy = ask_score(
                    "Adéquation",
                    row.get(
                        adequacy_column,
                        "",
                    ),
                )

                row[
                    adequacy_column
                ] = adequacy

                # Sauvegarde immédiate.
                save_rows(
                    path,
                    rows,
                    fieldnames,
                )

                # =====================================================
                # Fluidité
                # =====================================================

                fluency = ask_score(
                    "Fluidité",
                    row.get(
                        fluency_column,
                        "",
                    ),
                )

                row[
                    fluency_column
                ] = fluency

                # Sauvegarde immédiate.
                save_rows(
                    path,
                    rows,
                    fieldnames,
                )

            # ---------------------------------------------------------
            # Déterminer A/B/C gagnant pour cette phrase.
            # ---------------------------------------------------------

            row[
                "best_translation"
            ] = (
                calculate_best_translation(
                    row
                )
            )

            save_rows(
                path,
                rows,
                fieldnames,
            )

            print()

            print(
                "✓ Phrase complètement sauvegardée."
            )

            if row[
                "best_translation"
            ]:

                print(
                    "Meilleure traduction aveugle :",
                    row[
                        "best_translation"
                    ],
                )

    except KeyboardInterrupt:

        save_rows(
            path,
            rows,
            fieldnames,
        )

        next_index = (
            first_incomplete_row(
                rows
            )
        )

        print()
        print()

        print(
            "Évaluation interrompue."
        )

        print(
            "Toutes les notes déjà saisies "
            "ont été sauvegardées."
        )

        if next_index < len(
            rows
        ):

            print(
                "Prochaine phrase incomplète :",
                next_index + 1,
            )

        return

    print()

    print(
        "=" * 100
    )

    print(
        "ÉVALUATION DES 60 PHRASES TERMINÉE"
    )

    print(
        "=" * 100
    )


if __name__ == "__main__":
    main()