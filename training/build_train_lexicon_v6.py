from __future__ import annotations

import csv
import sqlite3
from collections import defaultdict
from pathlib import Path


PROJECT_ROOT = Path(__file__).resolve().parent.parent

DB_PATH = (
    PROJECT_ROOT
    / "database"
    / "database.sqlite"
)

OUTPUT_DIR = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "kelou_lexicon_train_v6"
)

DATASET_VERSION_ID = 6
QUALITY_THRESHOLD = 80.0


def normalize_source(text: str) -> str:
    return " ".join(
        (text or "")
        .strip()
        .lower()
        .split()
    )


def normalize_target(text: str) -> str:
    text = (
        (text or "")
        .strip()
        .lower()
    )

    for char in [
        "’",
        "‘",
        "´",
    ]:
        text = text.replace(
            char,
            "'",
        )

    return " ".join(
        text.split()
    )


def is_numeric(text: str) -> bool:
    value = (
        (text or "")
        .strip()
        .replace(".", "")
        .replace(",", "")
    )

    return value.isdigit()


def write_csv(
    path: Path,
    rows: list[dict],
) -> None:

    if not rows:
        return

    with path.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as handle:

        writer = csv.DictWriter(
            handle,
            fieldnames=list(
                rows[0].keys()
            ),
        )

        writer.writeheader()
        writer.writerows(rows)


def main() -> None:

    print("=" * 78)
    print(
        "KÉLOU — CONSTRUCTION DU LEXIQUE "
        "STRICT TRAIN / DATASET V6"
    )
    print("=" * 78)

    if not DB_PATH.is_file():
        raise FileNotFoundError(
            f"Base SQLite introuvable : {DB_PATH}"
        )

    OUTPUT_DIR.mkdir(
        parents=True,
        exist_ok=True,
    )

    connection = sqlite3.connect(
        DB_PATH
    )

    connection.row_factory = (
        sqlite3.Row
    )

    try:

        rows = connection.execute(
            """
            SELECT
                ce.id,
                ce.ar_td_latin,
                ce.fr,
                ce.quality_score,
                ce.domain,
                ce.register
            FROM dataset_split_entries AS dse
            JOIN corpus_entries AS ce
              ON ce.id = dse.corpus_entry_id
            WHERE dse.dataset_version_id = ?
              AND dse.split = 'train'
            ORDER BY ce.id
            """,
            (
                DATASET_VERSION_ID,
            ),
        ).fetchall()

        print()
        print(
            "Entrées TRAIN V6 :",
            len(rows),
        )

        # --------------------------------------------------------
        # Mots isolés du TRAIN uniquement
        # --------------------------------------------------------

        groups = defaultdict(list)

        for row in rows:

            source = normalize_source(
                row["ar_td_latin"]
            )

            if not source:
                continue

            if len(
                source.split()
            ) != 1:
                continue

            groups[source].append(
                row
            )

        print(
            "Sources lexicales TRAIN uniques :",
            len(groups),
        )

        # --------------------------------------------------------
        # Séparation ambigu / non ambigu
        # --------------------------------------------------------

        unambiguous = []
        ambiguous = []

        for source, items in groups.items():

            targets = defaultdict(
                list
            )

            for row in items:

                target = normalize_target(
                    row["fr"]
                )

                if target:
                    targets[target].append(
                        row
                    )

            if len(targets) == 1:

                target = next(
                    iter(
                        targets.keys()
                    )
                )

                qualities = [
                    float(
                        row[
                            "quality_score"
                        ]
                    )
                    for row in items
                    if (
                        row[
                            "quality_score"
                        ]
                        is not None
                    )
                ]

                avg_quality = (
                    sum(qualities)
                    / len(qualities)
                    if qualities
                    else 0.0
                )

                unambiguous.append(
                    {
                        "source":
                            source,

                        "fr":
                            target,

                        "occurrences":
                            len(items),

                        "avg_quality":
                            round(
                                avg_quality,
                                2,
                            ),

                        "domains":
                            " | ".join(
                                sorted(
                                    {
                                        row[
                                            "domain"
                                        ]
                                        for row
                                        in items
                                        if row[
                                            "domain"
                                        ]
                                    }
                                )
                            ),

                        "registers":
                            " | ".join(
                                sorted(
                                    {
                                        row[
                                            "register"
                                        ]
                                        for row
                                        in items
                                        if row[
                                            "register"
                                        ]
                                    }
                                )
                            ),
                    }
                )

            elif len(targets) > 1:

                ambiguous.append(
                    {
                        "source":
                            source,

                        "translations":
                            " | ".join(
                                sorted(
                                    targets.keys()
                                )
                            ),

                        "translation_count":
                            len(
                                targets
                            ),

                        "occurrences":
                            len(items),
                    }
                )

        # --------------------------------------------------------
        # Filtrage haute confiance
        # Même logique que le lexique global
        # --------------------------------------------------------

        high_confidence = []
        manual_review = []

        for row in unambiguous:

            source = (
                row["source"]
                .strip()
            )

            target = (
                row["fr"]
                .strip()
            )

            quality = float(
                row[
                    "avg_quality"
                ]
                or 0.0
            )

            reasons = []

            if (
                quality
                < QUALITY_THRESHOLD
            ):
                reasons.append(
                    "quality_below_80"
                )

            if (
                source.lower()
                == target.lower()
            ):
                reasons.append(
                    "source_equals_target"
                )

            if len(target) <= 1:
                reasons.append(
                    "target_too_short"
                )

            if is_numeric(
                source
            ):
                reasons.append(
                    "numeric_source"
                )

            if is_numeric(
                target
            ):
                reasons.append(
                    "numeric_target"
                )

            if (
                len(
                    target.split()
                )
                >= 7
            ):
                reasons.append(
                    "long_target_definition"
                )

            if reasons:

                manual_review.append(
                    {
                        **row,

                        "review_reasons":
                            " | ".join(
                                reasons
                            ),

                        "decision":
                            "",

                        "corrected_fr":
                            "",

                        "notes":
                            "",
                    }
                )

            else:

                high_confidence.append(
                    row
                )

        # --------------------------------------------------------
        # Tri
        # --------------------------------------------------------

        unambiguous.sort(
            key=lambda item:
                item["source"]
        )

        ambiguous.sort(
            key=lambda item: (
                -int(
                    item[
                        "translation_count"
                    ]
                ),
                item[
                    "source"
                ],
            )
        )

        high_confidence.sort(
            key=lambda item:
                item["source"]
        )

        manual_review.sort(
            key=lambda item:
                item["source"]
        )

        # --------------------------------------------------------
        # Écriture
        # --------------------------------------------------------

        unambiguous_path = (
            OUTPUT_DIR
            / "lexicon_unambiguous_train_v6.csv"
        )

        ambiguous_path = (
            OUTPUT_DIR
            / "lexicon_ambiguous_train_v6.csv"
        )

        high_path = (
            OUTPUT_DIR
            / "lexicon_high_confidence_train_v6.csv"
        )

        review_path = (
            OUTPUT_DIR
            / "lexicon_manual_review_train_v6.csv"
        )

        write_csv(
            unambiguous_path,
            unambiguous,
        )

        write_csv(
            ambiguous_path,
            ambiguous,
        )

        write_csv(
            high_path,
            high_confidence,
        )

        write_csv(
            review_path,
            manual_review,
        )

        total_sources = (
            len(
                unambiguous
            )
            + len(
                ambiguous
            )
        )

        high_pct = (
            100.0
            * len(
                high_confidence
            )
            / max(
                1,
                len(
                    unambiguous
                ),
            )
        )

        # --------------------------------------------------------
        # Résumé
        # --------------------------------------------------------

        print()
        print("=" * 78)
        print(
            "RÉSULTAT DU LEXIQUE "
            "STRICT TRAIN V6"
        )
        print("=" * 78)

        print(
            "Sources lexicales uniques :",
            total_sources,
        )

        print(
            "Non ambiguës             :",
            len(
                unambiguous
            ),
        )

        print(
            "Ambiguës                 :",
            len(
                ambiguous
            ),
        )

        print(
            "Haute confiance          :",
            len(
                high_confidence
            ),
        )

        print(
            "Révision manuelle        :",
            len(
                manual_review
            ),
        )

        print(
            "Taux haute confiance     :",
            f"{high_pct:.2f} %",
        )

        print()
        print(
            "Lexique haute confiance :",
            high_path,
        )

        print()
        print(
            "IMPORTANT : ce lexique "
            "a été construit exclusivement "
            "depuis le split TRAIN "
            "du Dataset V6."
        )

        print("=" * 78)

    finally:

        connection.close()


if __name__ == "__main__":
    main()