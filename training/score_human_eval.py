from __future__ import annotations

import argparse
import csv
import json
from collections import defaultdict
from pathlib import Path


SYSTEMS = {
    "word": {
        "label": "WORD / Greedy",
        "translation": "old_translation",
        "adequacy": "word_adequacy",
        "fluency": "word_fluency",
    },
    "bpe_greedy": {
        "label": "BPE / Greedy",
        "translation": "bpe_greedy_translation",
        "adequacy": "bpe_greedy_adequacy",
        "fluency": "bpe_greedy_fluency",
    },
    "bpe_beam": {
        "label": "BPE / Beam",
        "translation": "bpe_beam_translation",
        "adequacy": "bpe_beam_adequacy",
        "fluency": "bpe_beam_fluency",
    },
}


def parse_args():
    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — analyse des évaluations humaines "
            "WORD vs BPE Greedy vs BPE Beam."
        )
    )

    parser.add_argument(
        "--input",
        default=(
            "training/output/"
            "human_eval_v4_word_bpe_beam.csv"
        ),
        help="Fichier CSV d'évaluation humaine.",
    )

    parser.add_argument(
        "--output",
        default=(
            "training/output/"
            "human_eval_v4_scores.json"
        ),
        help="Rapport JSON généré.",
    )

    parser.add_argument(
        "--template",
        action="store_true",
        help=(
            "Ajoute les colonnes de notation "
            "si elles n'existent pas encore."
        ),
    )

    return parser.parse_args()


def safe_float(value):
    if value is None:
        return None

    value = str(value).strip()

    if not value:
        return None

    try:
        number = float(value)
    except ValueError:
        return None

    return number


def detect_length_column(fieldnames):
    candidates = [
        "length_category",
        "length_class",
        "category",
        "length",
        "sentence_length",
    ]

    for candidate in candidates:
        if candidate in fieldnames:
            return candidate

    return None


def ensure_score_columns(
    input_path: Path,
):
    with input_path.open(
        "r",
        encoding="utf-8-sig",
        newline="",
    ) as file:
        reader = csv.DictReader(file)

        rows = list(reader)

        fieldnames = list(
            reader.fieldnames or []
        )

    required_columns = []

    for system in SYSTEMS.values():
        required_columns.extend(
            [
                system["adequacy"],
                system["fluency"],
            ]
        )

    changed = False

    for column in required_columns:
        if column not in fieldnames:
            fieldnames.append(column)
            changed = True

    if not changed:
        print(
            "Les colonnes de notation "
            "existent déjà."
        )
        return

    for row in rows:
        for column in required_columns:
            row.setdefault(column, "")

    with input_path.open(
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

    print(
        "Colonnes de notation ajoutées :",
        input_path,
    )


def validate_score(
    value,
    row_number,
    column,
):
    score = safe_float(value)

    if score is None:
        return None

    if score < 1 or score > 5:
        raise ValueError(
            f"Ligne {row_number} : "
            f"{column}={score}. "
            "La note doit être comprise "
            "entre 1 et 5."
        )

    return score


def mean(values):
    values = [
        value
        for value in values
        if value is not None
    ]

    if not values:
        return None

    return sum(values) / len(values)


def rounded(value):
    if value is None:
        return None

    return round(value, 4)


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
            f"Fichier introuvable : "
            f"{input_path}"
        )

    if args.template:
        ensure_score_columns(
            input_path
        )

    with input_path.open(
        "r",
        encoding="utf-8-sig",
        newline="",
    ) as file:
        reader = csv.DictReader(file)

        fieldnames = (
            reader.fieldnames or []
        )

        rows = list(reader)

    if not rows:
        raise ValueError(
            "Le fichier CSV est vide."
        )

    length_column = (
        detect_length_column(
            fieldnames
        )
    )

    missing_columns = []

    for system in SYSTEMS.values():

        if (
            system["translation"]
            not in fieldnames
        ):
            missing_columns.append(
                system["translation"]
            )

        if (
            system["adequacy"]
            not in fieldnames
        ):
            missing_columns.append(
                system["adequacy"]
            )

        if (
            system["fluency"]
            not in fieldnames
        ):
            missing_columns.append(
                system["fluency"]
            )

    if missing_columns:
        raise ValueError(
            "Colonnes manquantes : "
            + ", ".join(
                sorted(
                    set(missing_columns)
                )
            )
            + "\nExécute d'abord le script "
            "avec --template."
        )

    scores = {}

    by_length = defaultdict(
        lambda: defaultdict(
            lambda: {
                "adequacy": [],
                "fluency": [],
                "global": [],
            }
        )
    )

    wins = defaultdict(int)
    ties = 0
    evaluated_rows = 0

    for system_name in SYSTEMS:
        scores[system_name] = {
            "adequacy": [],
            "fluency": [],
            "global": [],
        }

    for row_number, row in enumerate(
        rows,
        start=2,
    ):
        row_scores = {}

        has_any_score = False

        for (
            system_name,
            system,
        ) in SYSTEMS.items():

            adequacy = validate_score(
                row.get(
                    system["adequacy"]
                ),
                row_number,
                system["adequacy"],
            )

            fluency = validate_score(
                row.get(
                    system["fluency"]
                ),
                row_number,
                system["fluency"],
            )

            if (
                adequacy is not None
                or fluency is not None
            ):
                has_any_score = True

            global_score = None

            if (
                adequacy is not None
                and fluency is not None
            ):
                global_score = (
                    adequacy + fluency
                ) / 2.0

            scores[
                system_name
            ]["adequacy"].append(
                adequacy
            )

            scores[
                system_name
            ]["fluency"].append(
                fluency
            )

            scores[
                system_name
            ]["global"].append(
                global_score
            )

            row_scores[
                system_name
            ] = global_score

            if length_column:
                category = (
                    row.get(
                        length_column,
                        "inconnu",
                    )
                    .strip()
                    or "inconnu"
                )

                by_length[
                    category
                ][
                    system_name
                ][
                    "adequacy"
                ].append(
                    adequacy
                )

                by_length[
                    category
                ][
                    system_name
                ][
                    "fluency"
                ].append(
                    fluency
                )

                by_length[
                    category
                ][
                    system_name
                ][
                    "global"
                ].append(
                    global_score
                )

        if has_any_score:
            evaluated_rows += 1

        complete = {
            name: score
            for name, score
            in row_scores.items()
            if score is not None
        }

        if len(complete) == len(SYSTEMS):

            best_score = max(
                complete.values()
            )

            winners = [
                name
                for name, score
                in complete.items()
                if score == best_score
            ]

            if len(winners) == 1:
                wins[
                    winners[0]
                ] += 1
            else:
                ties += 1

    summary = {}

    for (
        system_name,
        system,
    ) in SYSTEMS.items():

        adequacy_mean = mean(
            scores[
                system_name
            ]["adequacy"]
        )

        fluency_mean = mean(
            scores[
                system_name
            ]["fluency"]
        )

        global_mean = mean(
            scores[
                system_name
            ]["global"]
        )

        completed = sum(
            value is not None
            for value
            in scores[
                system_name
            ]["global"]
        )

        summary[
            system_name
        ] = {
            "label":
                system["label"],

            "adequacy_mean":
                rounded(
                    adequacy_mean
                ),

            "fluency_mean":
                rounded(
                    fluency_mean
                ),

            "global_mean":
                rounded(
                    global_mean
                ),

            "completed":
                completed,

            "wins":
                wins[
                    system_name
                ],
        }

    length_summary = {}

    for (
        category,
        systems,
    ) in by_length.items():

        length_summary[
            category
        ] = {}

        for (
            system_name,
            values,
        ) in systems.items():

            length_summary[
                category
            ][
                system_name
            ] = {
                "adequacy_mean":
                    rounded(
                        mean(
                            values[
                                "adequacy"
                            ]
                        )
                    ),

                "fluency_mean":
                    rounded(
                        mean(
                            values[
                                "fluency"
                            ]
                        )
                    ),

                "global_mean":
                    rounded(
                        mean(
                            values[
                                "global"
                            ]
                        )
                    ),
            }

    report = {
        "total_rows":
            len(rows),

        "evaluated_rows":
            evaluated_rows,

        "length_column":
            length_column,

        "systems":
            summary,

        "ties":
            ties,

        "by_length":
            length_summary,
    }

    output_path.parent.mkdir(
        parents=True,
        exist_ok=True,
    )

    with output_path.open(
        "w",
        encoding="utf-8",
    ) as file:
        json.dump(
            report,
            file,
            ensure_ascii=False,
            indent=2,
        )

    print("=" * 92)
    print(
        "KÉLOU — ÉVALUATION HUMAINE "
        "DES MODÈLES"
    )
    print("=" * 92)

    print(
        f"Phrases disponibles : "
        f"{len(rows)}"
    )

    print(
        f"Phrases avec notes  : "
        f"{evaluated_rows}"
    )

    print()

    for (
        system_name,
        data,
    ) in summary.items():

        print("-" * 92)

        print(
            data["label"]
        )

        print(
            "Adéquation moyenne :",
            data[
                "adequacy_mean"
            ],
        )

        print(
            "Fluidité moyenne   :",
            data[
                "fluency_mean"
            ],
        )

        print(
            "Score global       :",
            data[
                "global_mean"
            ],
        )

        print(
            "Évaluations complètes :",
            data[
                "completed"
            ],
        )

        print(
            "Victoires           :",
            data[
                "wins"
            ],
        )

    print("-" * 92)

    print(
        "Égalités :",
        ties,
    )

    if length_summary:

        print()
        print("=" * 92)
        print(
            "RÉSULTATS PAR LONGUEUR"
        )
        print("=" * 92)

        for (
            category,
            systems,
        ) in length_summary.items():

            print()
            print(
                f"[{category}]"
            )

            for (
                system_name,
                values,
            ) in systems.items():

                label = (
                    SYSTEMS[
                        system_name
                    ]["label"]
                )

                print(
                    f"{label:<20} "
                    f"global="
                    f"{values['global_mean']}"
                )

    print()
    print("=" * 92)

    print(
        "Rapport JSON :",
        output_path,
    )

    print("=" * 92)


if __name__ == "__main__":
    main()