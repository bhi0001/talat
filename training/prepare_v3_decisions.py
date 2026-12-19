import argparse
import csv
import re
from collections import defaultdict
from pathlib import Path


ARTICLES = {
    "un",
    "une",
    "le",
    "la",
    "les",
    "du",
    "des",
}


def normalize_target(
    text: str,
) -> str:
    text = text.strip()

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

    text = re.sub(
        r"\s+([,.;:!?])",
        r"\1",
        text,
    )

    return text


def strip_initial_article(
    text: str,
) -> str:
    normalized = normalize_target(
        text
    )

    words = normalized.split()

    if (
        words
        and words[0].lower()
        in ARTICLES
    ):
        words = words[1:]

    return " ".join(
        words
    )


def has_spacing_anomaly(
    values,
) -> bool:
    """
    Détecte les cas où deux traductions deviennent
    identiques si on retire tous les espaces.

    Exemple :
    'sans aucun doute'
    'sansaucun doute'

    Ces cas sont envoyés en révision manuelle.
    """

    targets = list({
        normalize_target(
            value["traduction_fr"]
        )
        for value in values
    })

    for i, left in enumerate(
        targets
    ):
        for right in targets[
            i + 1:
        ]:

            compact_left = re.sub(
                r"\s+",
                "",
                left.lower(),
            )

            compact_right = re.sub(
                r"\s+",
                "",
                right.lower(),
            )

            if (
                compact_left
                == compact_right
                and left != right
            ):
                return True

    return False


def is_safe_article_variant(
    values,
) -> tuple[
    bool,
    str,
]:
    """
    Détecte uniquement les variantes sûres
    avec article initial.

    Exemples :
    moustique / un moustique
    porte / une porte
    médicament / le médicament

    Retour :
        (True, forme canonique sans article)
        ou
        (False, "")
    """

    targets = list({
        normalize_target(
            value["traduction_fr"]
        )
        for value in values
    })

    if len(targets) != 2:
        return (
            False,
            "",
        )

    first = targets[0]
    second = targets[1]

    first_without_article = (
        strip_initial_article(
            first
        )
    )

    second_without_article = (
        strip_initial_article(
            second
        )
    )

    if (
        first_without_article
        and
        first_without_article
        == second_without_article
    ):
        return (
            True,
            first_without_article,
        )

    return (
        False,
        "",
    )


def is_exact_normalization_variant(
    values,
) -> tuple[
    bool,
    str,
]:
    """
    Cas extrêmement sûr :
    les traductions deviennent exactement
    identiques après normalisation légère.
    """

    targets = [
        normalize_target(
            value["traduction_fr"]
        )
        for value in values
    ]

    unique_targets = set(
        targets
    )

    if len(unique_targets) == 1:
        return (
            True,
            targets[0],
        )

    return (
        False,
        "",
    )


def classify_group(
    values,
):
    """
    Produit une décision prudente.

    Catégories finales :
    - auto_safe
    - manual_typography
    - manual_equivalence
    - semantic_review
    """

    suggested_category = values[0].get(
        "suggested_category",
        "",
    )

    # --------------------------------------------------
    # 1. Cas identiques après normalisation
    # --------------------------------------------------

    (
        exact_safe,
        exact_target,
    ) = is_exact_normalization_variant(
        values
    )

    if exact_safe:
        return {
            "decision":
                "auto_safe",

            "canonical_target":
                exact_target,

            "reason":
                (
                    "Traductions identiques "
                    "après normalisation sûre."
                ),
        }

    # --------------------------------------------------
    # 2. Variantes avec article initial
    # --------------------------------------------------

    (
        article_safe,
        article_target,
    ) = is_safe_article_variant(
        values
    )

    if article_safe:
        return {
            "decision":
                "auto_safe",

            "canonical_target":
                article_target,

            "reason":
                (
                    "Variation limitée à "
                    "l'article français initial."
                ),
        }

    # --------------------------------------------------
    # 3. Anomalies d'espacement
    # --------------------------------------------------

    if has_spacing_anomaly(
        values
    ):
        return {
            "decision":
                "manual_typography",

            "canonical_target":
                "",

            "reason":
                (
                    "Probable anomalie "
                    "d'espacement ; validation "
                    "humaine nécessaire."
                ),
        }

    # --------------------------------------------------
    # 4. Traductions proches détectées auparavant
    # --------------------------------------------------

    if (
        suggested_category
        == "manual_equivalence_review"
    ):
        return {
            "decision":
                "manual_equivalence",

            "canonical_target":
                "",

            "reason":
                (
                    "Traductions probablement "
                    "équivalentes ; validation "
                    "humaine requise."
                ),
        }

    # --------------------------------------------------
    # 5. Tous les autres cas
    # --------------------------------------------------

    return {
        "decision":
            "semantic_review",

        "canonical_target":
            "",

        "reason":
            (
                "Sens potentiellement distinct "
                "ou ambiguïté lexicale."
            ),
    }


def main():
    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — préparation prudente "
            "des décisions de nettoyage "
            "pour Dataset V3."
        )
    )

    parser.add_argument(
        "--input",
        type=Path,
        default=Path(
            "training/output/"
            "dataset_v2_conflicts_suggestions.csv"
        ),
    )

    parser.add_argument(
        "--output",
        type=Path,
        default=Path(
            "training/output/"
            "dataset_v3_conflict_decisions.csv"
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

    if not rows:
        raise RuntimeError(
            "Le fichier d'entrée est vide."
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

    output_rows = []

    group_counts = defaultdict(
        int
    )

    for group_id, values in groups.items():

        analysis = classify_group(
            values
        )

        decision = analysis[
            "decision"
        ]

        canonical_target = analysis[
            "canonical_target"
        ]

        reason = analysis[
            "reason"
        ]

        group_counts[
            decision
        ] += 1

        for value in values:

            output_rows.append(
                {
                    **value,

                    "v3_group_decision":
                        decision,

                    "v3_canonical_target":
                        canonical_target,

                    "v3_reason":
                        reason,

                    "human_decision":
                        "",

                    "human_target":
                        "",

                    "human_comment":
                        "",
                }
            )

    fieldnames = list(
        output_rows[0].keys()
    )

    args.output.parent.mkdir(
        parents=True,
        exist_ok=True,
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
            output_rows
        )

    print(
        "=" * 76
    )

    print(
        "KÉLOU — DÉCISIONS PRUDENTES DATASET V3"
    )

    print(
        "=" * 76
    )

    print(
        f"Groupes analysés           : "
        f"{len(groups)}"
    )

    print(
        f"Auto-safe                  : "
        f"{group_counts['auto_safe']}"
    )

    print(
        f"Révision typographique     : "
        f"{group_counts['manual_typography']}"
    )

    print(
        f"Équivalence à confirmer    : "
        f"{group_counts['manual_equivalence']}"
    )

    print(
        f"Révision sémantique        : "
        f"{group_counts['semantic_review']}"
    )

    print(
        f"Lignes générées            : "
        f"{len(output_rows)}"
    )

    print(
        f"Fichier                    : "
        f"{args.output}"
    )

    print(
        "=" * 76
    )


if __name__ == "__main__":
    main()