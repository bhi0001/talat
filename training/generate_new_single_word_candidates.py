from __future__ import annotations

import csv
import hashlib
import random
import re
import sqlite3
from pathlib import Path


SEED = 2026
TARGET_COUNT = 80

ROOT = Path(__file__).resolve().parents[1]

CAMPAIGN_DIR = (
    ROOT
    / "training"
    / "output"
    / "hybrid_independent_campaign_01"
)

DATABASE_PATH = ROOT / "database" / "database.sqlite"

GLOBAL_LEXICON = (
    ROOT
    / "training"
    / "output"
    / "kelou_lexicon"
    / "lexicon_high_confidence.csv"
)

TRAIN_V6_LEXICON = (
    ROOT
    / "training"
    / "output"
    / "kelou_lexicon_train_v6"
    / "lexicon_high_confidence_train_v6.csv"
)

OUTPUT_FILE = (
    CAMPAIGN_DIR
    / "new_single_word_validation_work.csv"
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


def get_value(
    row: dict,
    names: list[str],
    default: str = "",
) -> str:
    for name in names:
        value = row.get(name)

        if value not in (None, ""):
            return str(value).strip()

    return default


def load_csv_sources(
    path: Path,
) -> set[str]:

    if not path.exists():
        raise FileNotFoundError(
            f"Fichier absent : {path}"
        )

    sources = set()

    with path.open(
        encoding="utf-8",
        newline="",
    ) as f:
        reader = csv.DictReader(f)

        for row in reader:
            source = get_value(
                row,
                [
                    "source",
                    "ar_td_latin",
                    "source_text",
                    "arabic_td",
                    "input",
                ],
            )

            source = normalize(source)

            if source:
                sources.add(source)

    return sources


def load_corpus_sources() -> set[str]:

    if not DATABASE_PATH.exists():
        raise FileNotFoundError(
            f"Base SQLite absente : "
            f"{DATABASE_PATH}"
        )

    conn = sqlite3.connect(
        DATABASE_PATH
    )

    conn.row_factory = sqlite3.Row

    try:
        cursor = conn.cursor()

        columns = cursor.execute(
            """
            PRAGMA table_info(corpus_entries)
            """
        ).fetchall()

        column_names = {
            row["name"]
            for row in columns
        }

        source_column = None

        for candidate in [
            "ar_td_latin",
            "source",
            "source_text",
            "arabic_td",
        ]:
            if candidate in column_names:
                source_column = candidate
                break

        if source_column is None:
            raise RuntimeError(
                "Impossible de détecter "
                "la colonne source dans "
                "corpus_entries."
            )

        query = (
            f"SELECT {source_column} "
            f"FROM corpus_entries "
            f"WHERE {source_column} "
            f"IS NOT NULL"
        )

        sources = set()

        for row in cursor.execute(query):
            value = normalize(
                row[source_column]
            )

            if value:
                sources.add(value)

        return sources

    finally:
        conn.close()


def is_single_word(
    text: str,
) -> bool:

    value = normalize(text)

    if not value:
        return False

    if len(value.split()) != 1:
        return False

    return bool(
        re.fullmatch(
            r"[a-zA-ZÀ-ÿ'’-]+",
            value,
        )
    )


def read_candidate_pool() -> list[dict]:
    """
    Génère un pool vide structuré.

    Les nouveaux mots ne doivent PAS être
    extraits du corpus ou des lexiques gelés,
    sinon ils ne seraient plus indépendants.

    Ce fichier sert donc de canevas de collecte
    humaine/documentée.
    """

    rows = []

    for index in range(
        1,
        TARGET_COUNT + 1,
    ):
        rows.append(
            {
                "evaluation_id":
                    f"NSW-{index:04d}",

                "source": "",

                "reference_fr": "",

                "category":
                    "new_single_word",

                "source_origin": "",

                "reference_origin": "",

                "human_validated": "0",

                "validator": "",

                "collection_date": "",

                "known_in_global_lexicon":
                    "",

                "known_in_train_v6_lexicon":
                    "",

                "exists_in_frozen_corpus":
                    "",

                "single_word_check":
                    "",

                "validation_status":
                    "pending",

                "rejection_reasons": "",

                "notes": "",
            }
        )

    return rows


def validate_row(
    row: dict,
    corpus_sources: set[str],
    global_sources: set[str],
    train_v6_sources: set[str],
) -> tuple[bool, list[str]]:

    reasons = []

    source = normalize(
        row.get("source", "")
    )

    if not source:
        reasons.append(
            "source_missing"
        )
        return False, reasons

    if not is_single_word(source):
        reasons.append(
            "not_single_word"
        )

    if source in corpus_sources:
        reasons.append(
            "exists_in_frozen_corpus"
        )

    if source in global_sources:
        reasons.append(
            "exists_in_global_lexicon"
        )

    if source in train_v6_sources:
        reasons.append(
            "exists_in_train_v6_lexicon"
        )

    return (
        len(reasons) == 0,
        reasons,
    )


def main() -> None:

    print("=" * 78)
    print(
        "KÉLOU — PRÉPARATION "
        "NEW_SINGLE_WORD"
    )
    print("=" * 78)

    CAMPAIGN_DIR.mkdir(
        parents=True,
        exist_ok=True,
    )

    print()
    print(
        "Chargement des ressources "
        "gelées..."
    )

    corpus_sources = (
        load_corpus_sources()
    )

    global_sources = (
        load_csv_sources(
            GLOBAL_LEXICON
        )
    )

    train_v6_sources = (
        load_csv_sources(
            TRAIN_V6_LEXICON
        )
    )

    print(
        f"Corpus gelé       : "
        f"{len(corpus_sources)} sources"
    )

    print(
        f"Lexique global    : "
        f"{len(global_sources)} sources"
    )

    print(
        f"Lexique TRAIN-V6  : "
        f"{len(train_v6_sources)} sources"
    )

    if OUTPUT_FILE.exists():

        print()
        print(
            "Le fichier de travail existe "
            "déjà."
        )

        print(
            "Aucune réinitialisation "
            "automatique n'est effectuée."
        )

        print(
            f"Fichier : {OUTPUT_FILE}"
        )

        return

    rows = read_candidate_pool()

    fieldnames = list(
        rows[0].keys()
    )

    with OUTPUT_FILE.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as f:

        writer = csv.DictWriter(
            f,
            fieldnames=fieldnames,
        )

        writer.writeheader()
        writer.writerows(rows)

    print()
    print(
        f"Gabarit créé      : "
        f"{len(rows)} lignes"
    )

    print(
        f"Catégorie         : "
        f"new_single_word"
    )

    print(
        f"Seed protocolaire : "
        f"{SEED}"
    )

    print()
    print(
        "SHA256 ressources gelées"
    )
    print("-" * 78)

    print(
        "Lexique global   : "
        f"{sha256_file(GLOBAL_LEXICON)}"
    )

    print(
        "Lexique TRAIN-V6 : "
        f"{sha256_file(TRAIN_V6_LEXICON)}"
    )

    print()
    print(
        "Fichier créé :"
    )
    print(
        OUTPUT_FILE.resolve()
    )

    print()
    print(
        "IMPORTANT : les colonnes source "
        "et reference_fr sont volontairement "
        "vides."
    )

    print(
        "Les mots doivent provenir d'une "
        "collecte indépendante/documentée, "
        "et non des ressources gelées."
    )

    print()
    print("=" * 78)


if __name__ == "__main__":
    main()