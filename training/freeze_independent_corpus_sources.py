from __future__ import annotations

import csv
import hashlib
import json
import sqlite3
from datetime import datetime
from pathlib import Path


ROOT = Path(__file__).resolve().parents[1]

DATABASE_PATH = ROOT / "database" / "database.sqlite"

CAMPAIGN_DIR = (
    ROOT
    / "training"
    / "output"
    / "hybrid_independent_campaign_01"
)

SNAPSHOT_FILE = (
    CAMPAIGN_DIR
    / "frozen_corpus_sources_9661.csv"
)

METADATA_FILE = (
    CAMPAIGN_DIR
    / "frozen_corpus_sources_9661_metadata.json"
)


def normalize(text: str) -> str:
    return " ".join(
        (text or "").strip().lower().split()
    )


def sha256_file(path: Path) -> str:
    digest = hashlib.sha256()

    with path.open("rb") as f:
        for chunk in iter(
            lambda: f.read(1024 * 1024),
            b"",
        ):
            digest.update(chunk)

    return digest.hexdigest()


def load_sources() -> list[str]:
    if not DATABASE_PATH.exists():
        raise FileNotFoundError(
            f"Base absente : {DATABASE_PATH}"
        )

    conn = sqlite3.connect(DATABASE_PATH)
    conn.row_factory = sqlite3.Row

    try:
        cursor = conn.cursor()

        columns = cursor.execute(
            "PRAGMA table_info(corpus_entries)"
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
                "Colonne source introuvable "
                "dans corpus_entries."
            )

        query = (
            f"SELECT {source_column} "
            f"FROM corpus_entries "
            f"WHERE {source_column} IS NOT NULL"
        )

        sources = {
            normalize(row[source_column])
            for row in cursor.execute(query)
            if normalize(row[source_column])
        }

        return sorted(sources)

    finally:
        conn.close()


def main() -> None:
    print("=" * 78)
    print("KÉLOU — GEL DU CORPUS POUR ÉVALUATION INDÉPENDANTE")
    print("=" * 78)

    CAMPAIGN_DIR.mkdir(
        parents=True,
        exist_ok=True,
    )

    # Protection contre un gel accidentellement écrasé.
    if SNAPSHOT_FILE.exists():
        raise RuntimeError(
            "Le snapshot existe déjà :\n"
            f"{SNAPSHOT_FILE}\n"
            "Aucun écrasement automatique n'est autorisé."
        )

    sources = load_sources()

    print(
        f"Sources normalisées uniques : {len(sources)}"
    )

    if len(sources) != 9661:
        raise RuntimeError(
            "Nombre inattendu de sources.\n"
            f"Attendu : 9661\n"
            f"Obtenu  : {len(sources)}\n"
            "Gel annulé."
        )

    with SNAPSHOT_FILE.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as f:
        writer = csv.writer(f)
        writer.writerow(["source_normalized"])

        for source in sources:
            writer.writerow([source])

    snapshot_hash = sha256_file(
        SNAPSHOT_FILE
    )

    metadata = {
        "campaign": "KELOU_HYBRID_INDEPENDENT_01",
        "resource": "frozen_corpus_sources",
        "source_database": str(DATABASE_PATH),
        "normalization": (
            "strip + lowercase + whitespace collapse"
        ),
        "unique_sources": len(sources),
        "snapshot_file": SNAPSHOT_FILE.name,
        "sha256": snapshot_hash,
        "created_at": datetime.now().astimezone().isoformat(),
        "immutable": True,
    }

    with METADATA_FILE.open(
        "w",
        encoding="utf-8",
    ) as f:
        json.dump(
            metadata,
            f,
            ensure_ascii=False,
            indent=2,
        )

        f.write("\n")

    print()
    print("Snapshot créé :")
    print(SNAPSHOT_FILE)

    print()
    print(
        f"Nombre de sources : {len(sources)}"
    )

    print(
        f"SHA256            : {snapshot_hash}"
    )

    print()
    print("Métadonnées :")
    print(METADATA_FILE)

    print()
    print(
        "IMPORTANT : ce snapshot ne devra plus "
        "être modifié pendant la campagne."
    )

    print("=" * 78)


if __name__ == "__main__":
    main()