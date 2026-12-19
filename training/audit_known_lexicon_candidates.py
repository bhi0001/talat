from __future__ import annotations

import csv
import json
import re
from collections import Counter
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

INPUT_PATH = (
    CAMPAIGN_DIR
    / "known_lexicon_candidates_80.csv"
)

OUTPUT_PATH = (
    CAMPAIGN_DIR
    / "known_lexicon_candidates_80_audited.csv"
)

SUMMARY_PATH = (
    CAMPAIGN_DIR
    / "known_lexicon_candidates_80_audit.json"
)


def normalize(text: str) -> str:
    return " ".join(
        (text or "")
        .strip()
        .split()
    )


def audit_translation(text: str) -> list[str]:

    value = normalize(text)

    reasons: list[str] = []

    if not value:
        reasons.append(
            "empty_translation"
        )

        return reasons

    # Très courte.
    if len(value) <= 2:
        reasons.append(
            "very_short_translation"
        )

    # Traduction anormalement longue
    # pour une entrée lexicale.
    if len(value.split()) >= 8:
        reasons.append(
            "long_definition"
        )

    # Fin potentiellement tronquée.
    suspicious_endings = (
        "'",
        "’",
        "-",
        "/",
    )

    if value.endswith(
        suspicious_endings
    ):
        reasons.append(
            "suspicious_truncated_ending"
        )

    # Exemples comme :
    # quelqu'u
    # l'
    # d'
    if re.search(
        r"\b\w{1,12}'[a-z]?$",
        value.lower(),
    ):
        reasons.append(
            "possible_truncation"
        )

    # Parenthèses non équilibrées.
    if (
        value.count("(")
        != value.count(")")
    ):
        reasons.append(
            "unbalanced_parentheses"
        )

    # Guillemets simples anormaux.
    if value.count("'") % 2 == 1:

        # On ne marque pas automatiquement
        # les formes françaises normales
        # comme l'homme, s'habiller, etc.
        normal_apostrophe = re.search(
            r"\b[cdjlmnstqu]'[a-zàâçéèêëîïôûùüÿœ]",
            value.lower(),
        )

        if not normal_apostrophe:
            reasons.append(
                "odd_apostrophe_pattern"
            )

    return reasons


def main() -> None:

    print("=" * 78)
    print(
        "KÉLOU — AUDIT DES 80 CANDIDATS "
        "KNOWN_LEXICON"
    )
    print("=" * 78)

    if not INPUT_PATH.is_file():
        raise FileNotFoundError(
            f"Fichier introuvable : {INPUT_PATH}"
        )

    with INPUT_PATH.open(
        encoding="utf-8",
        newline="",
    ) as handle:

        rows = list(
            csv.DictReader(handle)
        )

    output_rows = []

    counter = Counter()

    suspicious = 0

    for row in rows:

        candidate = (
            row.get(
                "lexicon_fr_candidate",
                "",
            )
        )

        reasons = audit_translation(
            candidate
        )

        status = (
            "review_priority"
            if reasons
            else "normal_review"
        )

        if reasons:
            suspicious += 1

            counter.update(
                reasons
            )

        output_rows.append({
            **row,

            "automatic_audit_status":
                status,

            "automatic_audit_reasons":
                " | ".join(
                    reasons
                ),
        })

    with OUTPUT_PATH.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as handle:

        writer = csv.DictWriter(
            handle,
            fieldnames=list(
                output_rows[0].keys()
            ),
        )

        writer.writeheader()
        writer.writerows(
            output_rows
        )

    summary = {
        "total_candidates":
            len(rows),

        "normal_review":
            len(rows)
            - suspicious,

        "review_priority":
            suspicious,

        "reason_counts":
            dict(counter),

        "important_note": (
            "L'audit automatique ne valide "
            "ni ne rejette une traduction. "
            "Toutes les références doivent "
            "être vérifiées humainement."
        ),
    }

    with SUMMARY_PATH.open(
        "w",
        encoding="utf-8",
    ) as handle:

        json.dump(
            summary,
            handle,
            ensure_ascii=False,
            indent=2,
        )

    print()
    print(
        "Candidats analysés :",
        len(rows),
    )

    print(
        "Revue normale      :",
        len(rows) - suspicious,
    )

    print(
        "Revue prioritaire  :",
        suspicious,
    )

    if counter:

        print()
        print(
            "Signaux détectés :"
        )

        for reason, count in (
            counter.most_common()
        ):

            print(
                f"  {reason:35s}: "
                f"{count}"
            )

    print()
    print(
        "CSV  :",
        OUTPUT_PATH,
    )

    print(
        "JSON :",
        SUMMARY_PATH,
    )

    print()
    print("=" * 78)


if __name__ == "__main__":
    main()