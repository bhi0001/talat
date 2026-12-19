from __future__ import annotations

import csv
import hashlib
import random
import re
from pathlib import Path


SEED = 2026

ROOT = Path(__file__).resolve().parents[1]

CAMPAIGN_DIR = (
    ROOT
    / "training"
    / "output"
    / "hybrid_independent_campaign_01"
)

WORK_FILE = (
    CAMPAIGN_DIR
    / "known_lexicon_validation_work.csv"
)

LEXICON_FILE = (
    ROOT
    / "training"
    / "output"
    / "kelou_lexicon"
    / "lexicon_high_confidence.csv"
)


def normalize(text: str) -> str:
    return " ".join(
        (text or "")
        .strip()
        .lower()
        .split()
    )


def sha256_file(path: Path) -> str:
    h = hashlib.sha256()

    with path.open("rb") as f:
        for chunk in iter(
            lambda: f.read(1024 * 1024),
            b"",
        ):
            h.update(chunk)

    return h.hexdigest()


def detect_suspicious_translation(
    translation: str,
) -> list[str]:

    reasons = []

    text = (translation or "").strip()

    if not text:
        reasons.append("empty_translation")

    if text.endswith(
        (",", ";", ":", "-", "/")
    ):
        reasons.append(
            "possible_truncation"
        )

    if re.search(
        r"\bquelqu['’]?[a-z]?$",
        text,
        flags=re.IGNORECASE,
    ):
        reasons.append(
            "possible_truncation"
        )

    apostrophes = text.count("'") + text.count("’")

    if apostrophes > 2:
        reasons.append(
            "odd_apostrophe_pattern"
        )

    return reasons


def get_value(
    row: dict,
    candidates: list[str],
    default: str = "",
) -> str:

    for name in candidates:
        value = row.get(name)

        if value not in (None, ""):
            return str(value)

    return default


def main() -> None:

    print("=" * 78)
    print(
        "KÉLOU — GÉNÉRATION D'UN CANDIDAT "
        "KNOWN_LEXICON DE REMPLACEMENT"
    )
    print("=" * 78)

    if not WORK_FILE.exists():
        raise FileNotFoundError(
            f"Fichier absent : {WORK_FILE}"
        )

    if not LEXICON_FILE.exists():
        raise FileNotFoundError(
            f"Lexique absent : {LEXICON_FILE}"
        )

    with WORK_FILE.open(
        encoding="utf-8",
        newline="",
    ) as f:
        work_rows = list(
            csv.DictReader(f)
        )

    if not work_rows:
        raise RuntimeError(
            "Le fichier de validation est vide."
        )

    fieldnames = list(
        work_rows[0].keys()
    )

    existing_sources = {
        normalize(row.get("source", ""))
        for row in work_rows
        if normalize(row.get("source", ""))
    }

    existing_ids = {
        row.get("evaluation_id", "").strip()
        for row in work_rows
    }

    replacement_id = "IND-0081"

    if replacement_id in existing_ids:
        print(
            f"{replacement_id} existe déjà."
        )
        print(
            "Aucune modification effectuée."
        )
        return

    with LEXICON_FILE.open(
        encoding="utf-8",
        newline="",
    ) as f:
        lexicon_rows = list(
            csv.DictReader(f)
        )

    eligible = []

    for row in lexicon_rows:

        source = get_value(
            row,
            [
                "source",
                "ar_td_latin",
                "source_text",
            ],
        ).strip()

        target = get_value(
            row,
            [
                "translation",
                "fr",
                "target",
                "target_fr",
                "best_translation",
            ],
        ).strip()

        if not source or not target:
            continue

        if normalize(source) in existing_sources:
            continue

        suspicious = (
            detect_suspicious_translation(
                target
            )
        )

        if suspicious:
            continue

        eligible.append(
            (
                source,
                target,
                row,
            )
        )

    if not eligible:
        raise RuntimeError(
            "Aucun candidat de remplacement "
            "éligible."
        )

    # Tri avant tirage afin que le résultat soit
    # indépendant de l'ordre physique du CSV.
    eligible.sort(
        key=lambda item: (
            normalize(item[0]),
            normalize(item[1]),
        )
    )

    rng = random.Random(SEED)
    source, target, lexical_row = (
        rng.choice(eligible)
    )

    new_row = {
        name: ""
        for name in fieldnames
    }

    new_row["evaluation_id"] = (
        replacement_id
    )
    new_row["source"] = source

    if "lexicon_fr_candidate" in new_row:
        new_row[
            "lexicon_fr_candidate"
        ] = target

    if "reference_fr_verified" in new_row:
        new_row[
            "reference_fr_verified"
        ] = ""

    if "decision" in new_row:
        new_row["decision"] = ""

    if "validator" in new_row:
        new_row["validator"] = ""

    if "validation_date" in new_row:
        new_row["validation_date"] = ""

    if "occurrences" in new_row:
        new_row["occurrences"] = get_value(
            lexical_row,
            [
                "occurrences",
                "count",
                "frequency",
            ],
            "1",
        )

    if "avg_quality" in new_row:
        new_row["avg_quality"] = get_value(
            lexical_row,
            [
                "avg_quality",
                "quality",
                "quality_score",
                "confidence",
            ],
            "",
        )

    if "domains" in new_row:
        new_row["domains"] = get_value(
            lexical_row,
            [
                "domains",
                "domain",
            ],
            "non_classe",
        )

    if "registers" in new_row:
        new_row["registers"] = get_value(
            lexical_row,
            [
                "registers",
                "register",
            ],
            "general",
        )

    if "notes" in new_row:
        new_row["notes"] = (
            "Candidat de remplacement de "
            "IND-0010, rejeté lors de la "
            "validation humaine. "
            f"Sélection reproductible seed={SEED}."
        )

    reasons = detect_suspicious_translation(
        target
    )

    if "automatic_audit_status" in new_row:
        new_row[
            "automatic_audit_status"
        ] = (
            "review_priority"
            if reasons
            else "normal_review"
        )

    if "automatic_audit_reasons" in new_row:
        new_row[
            "automatic_audit_reasons"
        ] = " | ".join(reasons)

    work_rows.append(new_row)

    with WORK_FILE.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as f:

        writer = csv.DictWriter(
            f,
            fieldnames=fieldnames,
        )

        writer.writeheader()
        writer.writerows(work_rows)

    print()
    print(
        f"Candidats lexicaux disponibles : "
        f"{len(lexicon_rows)}"
    )
    print(
        f"Candidats éligibles           : "
        f"{len(eligible)}"
    )

    print()
    print(
        f"Nouvelle entrée : {replacement_id}"
    )
    print(f"Source          : {source}")
    print(f"Proposition     : {target}")

    print()
    print(
        f"Seed            : {SEED}"
    )
    print(
        "SHA256 lexique  : "
        f"{sha256_file(LEXICON_FILE)}"
    )

    print()
    print(
        f"Ajout effectué dans :"
    )
    print(WORK_FILE)

    print()
    print("=" * 78)


if __name__ == "__main__":
    main()