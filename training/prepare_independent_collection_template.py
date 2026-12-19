from __future__ import annotations

import csv
from pathlib import Path


PROJECT_ROOT = (
    Path(__file__)
    .resolve()
    .parent
    .parent
)

CAMPAIGN_DIR = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "hybrid_independent_campaign_01"
)

OUTPUT_PATH = (
    CAMPAIGN_DIR
    / "collection_template_400.csv"
)

CATEGORIES = [
    ("known_lexicon", 80),
    ("new_single_word", 80),
    ("new_phrase_short", 80),
    ("new_phrase_medium", 80),
    ("new_phrase_long", 80),
]

FIELDNAMES = [
    "evaluation_id",
    "source",
    "reference_fr",
    "category",
    "source_origin",
    "reference_origin",
    "human_validated",
    "validator",
    "collection_date",
    "known_in_global_lexicon",
    "known_in_train_v6_lexicon",
    "exists_in_current_corpus",
    "notes",
]


def main() -> None:

    CAMPAIGN_DIR.mkdir(
        parents=True,
        exist_ok=True,
    )

    rows = []

    counter = 1

    for category, target_count in CATEGORIES:

        for _ in range(target_count):

            rows.append({
                "evaluation_id":
                    f"IND-{counter:04d}",

                "source":
                    "",

                "reference_fr":
                    "",

                "category":
                    category,

                "source_origin":
                    "",

                "reference_origin":
                    "",

                "human_validated":
                    "",

                "validator":
                    "",

                "collection_date":
                    "",

                "known_in_global_lexicon":
                    "",

                "known_in_train_v6_lexicon":
                    "",

                "exists_in_current_corpus":
                    "",

                "notes":
                    "",
            })

            counter += 1

    with OUTPUT_PATH.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as handle:

        writer = csv.DictWriter(
            handle,
            fieldnames=FIELDNAMES,
        )

        writer.writeheader()
        writer.writerows(rows)

    print("=" * 78)
    print(
        "KÉLOU — GABARIT DE COLLECTE "
        "INDÉPENDANTE"
    )
    print("=" * 78)

    print()
    print(
        "Nombre total :",
        len(rows),
    )

    print()

    for category, count in CATEGORIES:

        print(
            f"{category:22s}: "
            f"{count}"
        )

    print()
    print(
        "Fichier :",
        OUTPUT_PATH,
    )

    print()
    print(
        "IMPORTANT : ce fichier est un "
        "gabarit de collecte. Il ne doit "
        "pas encore être considéré comme "
        "le benchmark validé."
    )

    print("=" * 78)


if __name__ == "__main__":
    main()