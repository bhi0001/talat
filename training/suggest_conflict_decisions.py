import argparse
import csv
import re
import unicodedata
from collections import defaultdict
from difflib import SequenceMatcher
from pathlib import Path


ARTICLES = {
    "un",
    "une",
    "le",
    "la",
    "les",
    "des",
    "du",
    "de",
    "l",
}


def normalize_for_comparison(
    text: str,
) -> str:
    text = text.strip().lower()

    text = unicodedata.normalize(
        "NFKC",
        text,
    )

    text = (
        text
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


def remove_spaces(
    text: str,
) -> str:
    return re.sub(
        r"\s+",
        "",
        normalize_for_comparison(text),
    )


def remove_articles(
    text: str,
) -> str:
    normalized = normalize_for_comparison(
        text
    )

    tokens = normalized.split()

    while (
        tokens
        and tokens[0]
        in ARTICLES
    ):
        tokens.pop(0)

    return " ".join(tokens)


def compact_punctuation(
    text: str,
) -> str:
    text = normalize_for_comparison(
        text
    )

    text = re.sub(
        r"\s+([,.;:!?])",
        r"\1",
        text,
    )

    text = re.sub(
        r"(['])\s+",
        r"\1",
        text,
    )

    return text


def similarity(
    left: str,
    right: str,
) -> float:
    return SequenceMatcher(
        None,
        normalize_for_comparison(left),
        normalize_for_comparison(right),
    ).ratio()


def classify_pair(
    left: str,
    right: str,
):
    a = normalize_for_comparison(
        left
    )

    b = normalize_for_comparison(
        right
    )

    if a == b:
        return (
            "equivalent",
            1.00,
            "Traductions identiques après normalisation.",
        )

    if remove_spaces(a) == remove_spaces(b):
        return (
            "typo_spacing",
            0.99,
            "Différence limitée aux espaces.",
        )

    if (
        compact_punctuation(a)
        == compact_punctuation(b)
    ):
        return (
            "typo_punctuation",
            0.98,
            "Différence de ponctuation/apostrophe.",
        )

    if (
        remove_articles(a)
        == remove_articles(b)
        and remove_articles(a)
    ):
        return (
            "article_variant",
            0.96,
            "Différence principalement liée à un article.",
        )

    ratio = similarity(
        a,
        b,
    )

    if ratio >= 0.94:
        return (
            "near_typo",
            ratio,
            "Traductions très proches ; faute de saisie probable.",
        )

    if ratio >= 0.80:
        return (
            "near_equivalent",
            ratio,
            "Traductions proches ; révision humaine recommandée.",
        )

    return (
        "semantic_review",
        ratio,
        "Différence importante ; sens potentiellement distinct.",
    )


def classify_group(
    targets,
):
    unique_targets = list(
        dict.fromkeys(
            targets
        )
    )

    if len(unique_targets) < 2:
        return (
            "equivalent",
            1.00,
            "Une seule traduction distincte.",
        )

    results = []

    for index, first in enumerate(
        unique_targets
    ):
        for second in unique_targets[
            index + 1:
        ]:
            results.append(
                classify_pair(
                    first,
                    second,
                )
            )

    categories = [
        item[0]
        for item in results
    ]

    confidences = [
        item[1]
        for item in results
    ]

    if all(
        category in {
            "equivalent",
            "typo_spacing",
            "typo_punctuation",
            "article_variant",
            "near_typo",
        }
        for category in categories
    ):
        category = "automatic_review"

    elif all(
        category != "semantic_review"
        for category in categories
    ):
        category = "manual_equivalence_review"

    else:
        category = "semantic_review"

    confidence = min(
        confidences
    )

    explanations = sorted({
        item[2]
        for item in results
    })

    return (
        category,
        confidence,
        " | ".join(
            explanations
        ),
    )


def main():
    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — suggestion automatique "
            "pour les conflits multi-traductions."
        )
    )

    parser.add_argument(
        "--input",
        type=Path,
        default=Path(
            "training/output/"
            "dataset_v2_conflicts_review.csv"
        ),
    )

    parser.add_argument(
        "--output",
        type=Path,
        default=Path(
            "training/output/"
            "dataset_v2_conflicts_suggestions.csv"
        ),
    )

    args = parser.parse_args()

    if not args.input.exists():
        raise FileNotFoundError(
            f"Fichier introuvable : "
            f"{args.input}"
        )

    with args.input.open(
        "r",
        encoding="utf-8-sig",
        newline="",
    ) as file:
        rows = list(
            csv.DictReader(
                file
            )
        )

    groups = defaultdict(
        list
    )

    for row in rows:
        groups[
            row["group_id"]
        ].append(
            row
        )

    group_analysis = {}

    for group_id, values in groups.items():

        targets = [
            value["traduction_fr"]
            for value in values
        ]

        (
            category,
            confidence,
            explanation,
        ) = classify_group(
            targets
        )

        group_analysis[
            group_id
        ] = {
            "category":
                category,

            "confidence":
                confidence,

            "explanation":
                explanation,
        }

    fieldnames = list(
        rows[0].keys()
    ) + [
        "suggested_category",
        "suggested_confidence",
        "suggested_action",
        "suggested_comment",
    ]

    args.output.parent.mkdir(
        parents=True,
        exist_ok=True,
    )

    counters = defaultdict(
        int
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

        for row in rows:

            analysis = group_analysis[
                row["group_id"]
            ]

            category = analysis[
                "category"
            ]

            counters[
                category
            ] += 1

            if (
                category
                == "automatic_review"
            ):
                action = (
                    "verify_then_keep_or_correct"
                )

            elif (
                category
                == "manual_equivalence_review"
            ):
                action = (
                    "manual_review"
                )

            else:
                action = (
                    "semantic_review"
                )

            enriched = {
                **row,

                "suggested_category":
                    category,

                "suggested_confidence":
                    f"{analysis['confidence']:.4f}",

                "suggested_action":
                    action,

                "suggested_comment":
                    analysis["explanation"],
            }

            writer.writerow(
                enriched
            )

    group_counts = defaultdict(
        int
    )

    for analysis in (
        group_analysis.values()
    ):
        group_counts[
            analysis["category"]
        ] += 1

    print(
        "=" * 76
    )

    print(
        "KÉLOU — SUGGESTIONS AUTOMATIQUES "
        "POUR LES CONFLITS"
    )

    print(
        "=" * 76
    )

    print(
        f"Groupes analysés             : "
        f"{len(groups)}"
    )

    print(
        f"Révision simple probable     : "
        f"{group_counts['automatic_review']}"
    )

    print(
        f"Équivalence à confirmer      : "
        f"{group_counts['manual_equivalence_review']}"
    )

    print(
        f"Révision sémantique requise  : "
        f"{group_counts['semantic_review']}"
    )

    print(
        f"Fichier généré               : "
        f"{args.output}"
    )

    print(
        "=" * 76
    )


if __name__ == "__main__":
    main()