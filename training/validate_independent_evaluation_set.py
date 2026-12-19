from __future__ import annotations

import csv
import json
import sqlite3
from collections import Counter
from pathlib import Path


PROJECT_ROOT = Path(__file__).resolve().parent.parent

DB_PATH = (
    PROJECT_ROOT
    / "database"
    / "database.sqlite"
)

CAMPAIGN_DIR = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "hybrid_independent_campaign_01"
)

DATASET_PATH = (
    CAMPAIGN_DIR
    / "independent_evaluation_set.csv"
)

MANIFEST_PATH = (
    CAMPAIGN_DIR
    / "campaign_manifest.json"
)

GLOBAL_LEXICON_PATH = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "kelou_lexicon"
    / "lexicon_high_confidence.csv"
)

TRAIN_V6_LEXICON_PATH = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "kelou_lexicon_train_v6"
    / "lexicon_high_confidence_train_v6.csv"
)

REPORT_PATH = (
    CAMPAIGN_DIR
    / "validation_report.json"
)

VALIDATED_PATH = (
    CAMPAIGN_DIR
    / "independent_evaluation_validated.csv"
)

REJECTED_PATH = (
    CAMPAIGN_DIR
    / "independent_evaluation_rejected.csv"
)


ALLOWED_CATEGORIES = {
    "known_lexicon",
    "new_single_word",
    "new_phrase_short",
    "new_phrase_medium",
    "new_phrase_long",
}


def normalize(text: str) -> str:
    return " ".join(
        (text or "")
        .strip()
        .lower()
        .split()
    )


def load_lexicon(
    path: Path,
) -> set[str]:

    if not path.is_file():
        raise FileNotFoundError(
            f"Lexique introuvable : {path}"
        )

    with path.open(
        encoding="utf-8",
        newline="",
    ) as handle:

        return {
            normalize(row["source"])
            for row in csv.DictReader(handle)
            if normalize(
                row.get("source", "")
            )
        }


def load_corpus_sources() -> set[str]:

    if not DB_PATH.is_file():
        raise FileNotFoundError(
            f"Base introuvable : {DB_PATH}"
        )

    connection = sqlite3.connect(
        DB_PATH
    )

    try:

        rows = connection.execute(
            """
            SELECT ar_td_latin
            FROM corpus_entries
            WHERE ar_td_latin IS NOT NULL
            """
        ).fetchall()

    finally:
        connection.close()

    return {
        normalize(row[0])
        for row in rows
        if normalize(row[0])
    }


def expected_category(
    source: str,
) -> str:

    count = len(
        normalize(source).split()
    )

    if count == 1:
        return "new_single_word"

    if 2 <= count <= 3:
        return "new_phrase_short"

    if 4 <= count <= 6:
        return "new_phrase_medium"

    return "new_phrase_long"


def truthy(
    value: str,
) -> bool:

    return normalize(value) in {
        "1",
        "true",
        "yes",
        "oui",
        "validated",
        "validé",
        "valide",
    }


def write_rows(
    path: Path,
    rows: list[dict],
) -> None:

    if not rows:
        path.write_text(
            "",
            encoding="utf-8",
        )
        return

    fieldnames = list(
        rows[0].keys()
    )

    with path.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as handle:

        writer = csv.DictWriter(
            handle,
            fieldnames=fieldnames,
        )

        writer.writeheader()
        writer.writerows(rows)


def main() -> None:

    print("=" * 78)
    print(
        "KÉLOU — VALIDATION DU JEU "
        "D'ÉVALUATION INDÉPENDANT"
    )
    print("=" * 78)

    if not DATASET_PATH.is_file():
        raise FileNotFoundError(
            f"Fichier d'évaluation introuvable : "
            f"{DATASET_PATH}"
        )

    if not MANIFEST_PATH.is_file():
        raise FileNotFoundError(
            f"Manifest introuvable : "
            f"{MANIFEST_PATH}"
        )

    with MANIFEST_PATH.open(
        encoding="utf-8",
    ) as handle:
        manifest = json.load(handle)

    global_lexicon = load_lexicon(
        GLOBAL_LEXICON_PATH
    )

    train_lexicon = load_lexicon(
        TRAIN_V6_LEXICON_PATH
    )

    corpus_sources = (
        load_corpus_sources()
    )

    with DATASET_PATH.open(
        encoding="utf-8",
        newline="",
    ) as handle:

        rows = list(
            csv.DictReader(handle)
        )

    normalized_sources = [
        normalize(
            row.get("source", "")
        )
        for row in rows
    ]

    source_counts = Counter(
        source
        for source in normalized_sources
        if source
    )

    validated = []
    rejected = []

    rejection_counter = Counter()

    for index, row in enumerate(
        rows,
        start=1,
    ):

        source = normalize(
            row.get("source", "")
        )

        reference = (
            row.get(
                "reference_fr",
                ""
            )
            .strip()
        )

        category = normalize(
            row.get(
                "category",
                ""
            )
        )

        reasons = []

        # --------------------------------------------------
        # Champs obligatoires
        # --------------------------------------------------

        if not source:
            reasons.append(
                "empty_source"
            )

        if not reference:
            reasons.append(
                "empty_reference_fr"
            )

        if category not in ALLOWED_CATEGORIES:
            reasons.append(
                "invalid_category"
            )

        # --------------------------------------------------
        # Doublon interne
        # --------------------------------------------------

        if (
            source
            and source_counts[source] > 1
        ):
            reasons.append(
                "duplicate_source_in_evaluation"
            )

        # --------------------------------------------------
        # Présence dans ressources figées
        # --------------------------------------------------

        in_global = (
            source in global_lexicon
        )

        in_train = (
            source in train_lexicon
        )

        in_corpus = (
            source in corpus_sources
        )

        # --------------------------------------------------
        # Règles known_lexicon
        # --------------------------------------------------

        if (
            category
            == "known_lexicon"
        ):

            if not in_global:
                reasons.append(
                    "known_lexicon_not_in_global_lexicon"
                )

        # --------------------------------------------------
        # Règles new_*
        # --------------------------------------------------

        if category.startswith(
            "new_"
        ):

            if in_corpus:
                reasons.append(
                    "new_source_exists_in_frozen_corpus"
                )

            if in_global:
                reasons.append(
                    "new_source_exists_in_global_lexicon"
                )

            if in_train:
                reasons.append(
                    "new_source_exists_in_train_v6_lexicon"
                )

            if source:
                expected = (
                    expected_category(
                        source
                    )
                )

                if category != expected:
                    reasons.append(
                        "category_length_mismatch"
                    )

        # --------------------------------------------------
        # Validation humaine
        # --------------------------------------------------

        human_validated = truthy(
            row.get(
                "human_validated",
                ""
            )
        )

        if not human_validated:
            reasons.append(
                "reference_not_human_validated"
            )

        # --------------------------------------------------
        # Métadonnées calculées
        # --------------------------------------------------

        enriched = {
            **row,

            "known_in_global_lexicon":
                "1" if in_global else "0",

            "known_in_train_v6_lexicon":
                "1" if in_train else "0",

            "exists_in_current_corpus":
                "1" if in_corpus else "0",

            "validation_status":
                (
                    "accepted"
                    if not reasons
                    else "rejected"
                ),

            "validation_reasons":
                " | ".join(reasons),
        }

        if reasons:

            rejected.append(
                enriched
            )

            rejection_counter.update(
                reasons
            )

        else:

            validated.append(
                enriched
            )

    write_rows(
        VALIDATED_PATH,
        validated,
    )

    write_rows(
        REJECTED_PATH,
        rejected,
    )

    category_counts = Counter(
        row.get(
            "category",
            ""
        )
        for row in validated
    )

    report = {
        "campaign_name":
            manifest.get(
                "campaign_name"
            ),

        "total_rows":
            len(rows),

        "accepted_rows":
            len(validated),

        "rejected_rows":
            len(rejected),

        "acceptance_rate_percent":
            round(
                (
                    100
                    * len(validated)
                    / max(
                        1,
                        len(rows),
                    )
                ),
                4,
            ),

        "accepted_categories":
            dict(
                category_counts
            ),

        "rejection_reasons":
            dict(
                rejection_counter
            ),

        "frozen_resources": {
            "corpus_sources":
                len(corpus_sources),

            "global_lexicon_sources":
                len(global_lexicon),

            "train_v6_lexicon_sources":
                len(train_lexicon),
        },
    }

    with REPORT_PATH.open(
        "w",
        encoding="utf-8",
    ) as handle:

        json.dump(
            report,
            handle,
            ensure_ascii=False,
            indent=2,
        )

    print()
    print(
        "Entrées analysées       :",
        len(rows),
    )

    print(
        "Entrées acceptées       :",
        len(validated),
    )

    print(
        "Entrées rejetées        :",
        len(rejected),
    )

    print(
        "Taux d'acceptation      :",
        f"{report['acceptance_rate_percent']:.2f} %",
    )

    print()
    print(
        "Corpus figé             :",
        len(corpus_sources),
        "sources",
    )

    print(
        "Lexique global          :",
        len(global_lexicon),
    )

    print(
        "Lexique TRAIN-V6        :",
        len(train_lexicon),
    )

    print()

    if category_counts:

        print(
            "Répartition acceptée :"
        )

        for category in sorted(
            category_counts
        ):
            print(
                f"  {category:20s}: "
                f"{category_counts[category]}"
            )

    if rejection_counter:

        print()
        print(
            "Principales causes "
            "de rejet :"
        )

        for reason, count in (
            rejection_counter
            .most_common()
        ):
            print(
                f"  {reason:45s}: "
                f"{count}"
            )

    print()
    print(
        "Validées :",
        VALIDATED_PATH,
    )

    print(
        "Rejetées :",
        REJECTED_PATH,
    )

    print(
        "Rapport  :",
        REPORT_PATH,
    )

    print()
    print("=" * 78)

    if not rows:
        print(
            "STRUCTURE VALIDÉE — "
            "LE JEU EST ENCORE VIDE"
        )

    elif rejected:
        print(
            "VALIDATION TERMINÉE "
            "AVEC DES REJETS"
        )

    else:
        print(
            "VALIDATION TERMINÉE "
            "SANS FUITE DÉTECTÉE"
        )

    print("=" * 78)


if __name__ == "__main__":
    main()