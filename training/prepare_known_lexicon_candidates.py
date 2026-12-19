from __future__ import annotations

import csv
import hashlib
import json
import random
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

LEXICON_PATH = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "kelou_lexicon"
    / "lexicon_high_confidence.csv"
)

OUTPUT_PATH = (
    CAMPAIGN_DIR
    / "known_lexicon_candidates_80.csv"
)

SUMMARY_PATH = (
    CAMPAIGN_DIR
    / "known_lexicon_candidates_80.json"
)

SEED = 2026
TARGET_SIZE = 80


def sha256_file(path: Path) -> str:
    digest = hashlib.sha256()

    with path.open("rb") as handle:
        for chunk in iter(
            lambda: handle.read(1024 * 1024),
            b"",
        ):
            digest.update(chunk)

    return digest.hexdigest()


def normalize(text: str) -> str:
    return " ".join(
        (text or "")
        .strip()
        .lower()
        .split()
    )


def main() -> None:

    print("=" * 78)
    print(
        "KÉLOU — SÉLECTION DES 80 CANDIDATS "
        "KNOWN_LEXICON"
    )
    print("=" * 78)

    if not LEXICON_PATH.is_file():
        raise FileNotFoundError(
            f"Lexique introuvable : {LEXICON_PATH}"
        )

    CAMPAIGN_DIR.mkdir(
        parents=True,
        exist_ok=True,
    )

    with LEXICON_PATH.open(
        encoding="utf-8",
        newline="",
    ) as handle:
        rows = list(
            csv.DictReader(handle)
        )

    candidates = []

    for row in rows:

        source = normalize(
            row.get("source", "")
        )

        target = (
            row.get("fr", "")
            .strip()
        )

        if not source or not target:
            continue

        # Sécurité : uniquement mots isolés.
        if len(source.split()) != 1:
            continue

        quality_text = (
            row.get(
                "avg_quality",
                ""
            )
            .strip()
        )

        quality = (
            float(quality_text)
            if quality_text
            else 0.0
        )

        candidates.append({
            "source":
                source,

            # ATTENTION :
            # ce n'est PAS encore la référence
            # officielle d'évaluation.
            "lexicon_fr_candidate":
                target,

            "occurrences":
                row.get(
                    "occurrences",
                    ""
                ),

            "avg_quality":
                quality,

            "domains":
                row.get(
                    "domains",
                    ""
                ),

            "registers":
                row.get(
                    "registers",
                    ""
                ),
        })

    if len(candidates) < TARGET_SIZE:
        raise RuntimeError(
            "Nombre insuffisant de candidats "
            "dans le lexique."
        )

    # ---------------------------------------------------------
    # Sélection reproductible
    # ---------------------------------------------------------

    rng = random.Random(
        SEED
    )

    shuffled = (
        candidates.copy()
    )

    rng.shuffle(
        shuffled
    )

    selected = (
        shuffled[
            :TARGET_SIZE
        ]
    )

    # ---------------------------------------------------------
    # Construction du fichier de vérification humaine
    # ---------------------------------------------------------

    output_rows = []

    for index, row in enumerate(
        selected,
        start=1,
    ):

        output_rows.append({
            "evaluation_id":
                f"IND-{index:04d}",

            "source":
                row["source"],

            "lexicon_fr_candidate":
                row[
                    "lexicon_fr_candidate"
                ],

            "reference_fr_verified":
                "",

            "decision":
                "",

            "validator":
                "",

            "validation_date":
                "",

            "occurrences":
                row["occurrences"],

            "avg_quality":
                row["avg_quality"],

            "domains":
                row["domains"],

            "registers":
                row["registers"],

            "notes":
                "",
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
        "seed":
            SEED,

        "target_size":
            TARGET_SIZE,

        "available_candidates":
            len(candidates),

        "selected_candidates":
            len(output_rows),

        "lexicon_path":
            str(
                LEXICON_PATH
            ),

        "lexicon_sha256":
            sha256_file(
                LEXICON_PATH
            ),

        "output_path":
            str(
                OUTPUT_PATH
            ),

        "important_note": (
            "lexicon_fr_candidate est uniquement "
            "une proposition issue du lexique figé. "
            "reference_fr_verified doit être validée "
            "indépendamment avant inclusion dans "
            "le benchmark."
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
        "Candidats disponibles :",
        len(candidates),
    )

    print(
        "Candidats sélectionnés:",
        len(output_rows),
    )

    print(
        "Seed                  :",
        SEED,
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
    print(
        "IMPORTANT : aucune traduction de ce "
        "fichier n'est encore une référence "
        "scientifique validée."
    )

    print("=" * 78)


if __name__ == "__main__":
    main()