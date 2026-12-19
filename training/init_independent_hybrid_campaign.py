from __future__ import annotations

import csv
import hashlib
import json
import sqlite3
from datetime import datetime
from pathlib import Path


PROJECT_ROOT = (
    Path(__file__)
    .resolve()
    .parent
    .parent
)

DB_PATH = (
    PROJECT_ROOT
    / "database"
    / "database.sqlite"
)

MODEL_PATH = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "model_26"
    / "best_model.pt"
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

HYBRID_SUMMARY_PATH = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "hybrid_evaluation_model_26"
    / "summary.json"
)

DATASET_VERSION_ID = 6
MODEL_ID = 26

CAMPAIGN_NAME = (
    "KELOU_HYBRID_INDEPENDENT_01"
)

OUTPUT_DIR = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "hybrid_independent_campaign_01"
)


def sha256_file(
    path: Path,
) -> str | None:

    if not path.is_file():
        return None

    digest = hashlib.sha256()

    with path.open("rb") as handle:

        for chunk in iter(
            lambda: handle.read(
                1024 * 1024
            ),
            b"",
        ):
            digest.update(chunk)

    return digest.hexdigest()


def normalize_source(
    text: str,
) -> str:

    return " ".join(
        (text or "")
        .strip()
        .lower()
        .split()
    )


def load_lexicon_sources(
    path: Path,
) -> set[str]:

    if not path.is_file():
        return set()

    with path.open(
        encoding="utf-8",
        newline="",
    ) as handle:

        return {
            normalize_source(
                row["source"]
            )
            for row
            in csv.DictReader(handle)
            if row.get("source")
        }


def fetch_dataset_snapshot(
    connection: sqlite3.Connection,
) -> dict:

    connection.row_factory = (
        sqlite3.Row
    )

    row = connection.execute(
        """
        SELECT
            id,
            name,
            seed,
            train_ratio,
            validation_ratio,
            test_ratio,
            total_entries,
            train_count,
            validation_count,
            test_count,
            corpus_hash,
            generated_at
        FROM dataset_versions
        WHERE id = ?
        """,
        (
            DATASET_VERSION_ID,
        ),
    ).fetchone()

    if row is None:
        raise RuntimeError(
            "Dataset V6 introuvable."
        )

    return dict(row)


def fetch_existing_sources(
    connection: sqlite3.Connection,
) -> set[str]:

    rows = connection.execute(
        """
        SELECT ar_td_latin
        FROM corpus_entries
        """
    ).fetchall()

    return {
        normalize_source(
            row[0]
        )
        for row in rows
        if row[0]
    }


def load_json(
    path: Path,
) -> dict | None:

    if not path.is_file():
        return None

    with path.open(
        encoding="utf-8",
    ) as handle:

        return json.load(handle)


def write_template(
    path: Path,
) -> None:

    fieldnames = [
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


def main() -> None:

    print("=" * 78)
    print(
        "KÉLOU — INITIALISATION "
        "CAMPAGNE HYBRIDE INDÉPENDANTE"
    )
    print("=" * 78)

    OUTPUT_DIR.mkdir(
        parents=True,
        exist_ok=True,
    )

    if not DB_PATH.is_file():
        raise FileNotFoundError(
            f"Base introuvable : {DB_PATH}"
        )

    connection = sqlite3.connect(
        DB_PATH
    )

    try:

        dataset = (
            fetch_dataset_snapshot(
                connection
            )
        )

        current_corpus_sources = (
            fetch_existing_sources(
                connection
            )
        )

    finally:
        connection.close()

    global_lexicon_sources = (
        load_lexicon_sources(
            GLOBAL_LEXICON_PATH
        )
    )

    train_v6_lexicon_sources = (
        load_lexicon_sources(
            TRAIN_V6_LEXICON_PATH
        )
    )

    hybrid_summary = load_json(
        HYBRID_SUMMARY_PATH
    )

    frozen_at = (
        datetime.now()
        .astimezone()
        .isoformat()
    )

    manifest = {
        "campaign_name":
            CAMPAIGN_NAME,

        "status":
            "initialized",

        "frozen_at":
            frozen_at,

        "scientific_goal": (
            "Évaluer séparément et conjointement "
            "le Transformer, le lexique et "
            "KÉLOU Hybrid sur une campagne "
            "dont les données sont documentées "
            "après gel des artefacts."
        ),

        "dataset": dataset,

        "model": {
            "id":
                MODEL_ID,

            "checkpoint":
                str(
                    MODEL_PATH
                ),

            "checkpoint_sha256":
                sha256_file(
                    MODEL_PATH
                ),
        },

        "global_lexicon": {
            "path":
                str(
                    GLOBAL_LEXICON_PATH
                ),

            "sha256":
                sha256_file(
                    GLOBAL_LEXICON_PATH
                ),

            "source_count":
                len(
                    global_lexicon_sources
                ),
        },

        "train_v6_lexicon": {
            "path":
                str(
                    TRAIN_V6_LEXICON_PATH
                ),

            "sha256":
                sha256_file(
                    TRAIN_V6_LEXICON_PATH
                ),

            "source_count":
                len(
                    train_v6_lexicon_sources
                ),
        },

        "current_corpus": {
            "unique_normalized_sources":
                len(
                    current_corpus_sources
                )
        },

        "previous_operational_evaluation":
            hybrid_summary,

        "evaluation_protocol": {

            "target_size":
                "300-500",

            "categories": {

                "known_lexicon":
                    (
                        "Entrée couverte par le "
                        "lexique global figé. "
                        "La référence devra être "
                        "validée indépendamment."
                    ),

                "new_single_word":
                    (
                        "Mot nouvellement collecté, "
                        "absent du corpus et du "
                        "lexique au moment du gel."
                    ),

                "new_phrase_short":
                    (
                        "Nouvelle phrase de 2 à 3 mots."
                    ),

                "new_phrase_medium":
                    (
                        "Nouvelle phrase de 4 à 6 mots."
                    ),

                "new_phrase_long":
                    (
                        "Nouvelle phrase de 7 mots "
                        "ou plus."
                    ),
            },

            "important_rule":
                (
                    "Les catégories new_* ne doivent "
                    "pas être extraites du corpus "
                    "utilisé pour V6. Leur référence "
                    "française doit être établie ou "
                    "validée indépendamment."
                ),
        },
    }

    manifest_path = (
        OUTPUT_DIR
        / "campaign_manifest.json"
    )

    template_path = (
        OUTPUT_DIR
        / "independent_evaluation_set.csv"
    )

    protocol_path = (
        OUTPUT_DIR
        / "PROTOCOL.txt"
    )

    with manifest_path.open(
        "w",
        encoding="utf-8",
    ) as handle:

        json.dump(
            manifest,
            handle,
            ensure_ascii=False,
            indent=2,
        )

    write_template(
        template_path
    )

    protocol_text = f"""
KÉLOU — CAMPAGNE HYBRIDE INDÉPENDANTE 01
==========================================

Date du gel
-----------
{frozen_at}

Dataset figé
------------
ID      : {dataset["id"]}
Nom     : {dataset["name"]}
Total   : {dataset["total_entries"]}
Train   : {dataset["train_count"]}
Valid.  : {dataset["validation_count"]}
Test    : {dataset["test_count"]}
Hash    : {dataset["corpus_hash"]}

Modèle figé
-----------
ID      : {MODEL_ID}
Path    : {MODEL_PATH}
SHA256  : {sha256_file(MODEL_PATH)}

Lexique global figé
-------------------
Entrées : {len(global_lexicon_sources)}
SHA256  : {sha256_file(GLOBAL_LEXICON_PATH)}

Lexique TRAIN-V6 figé
---------------------
Entrées : {len(train_v6_lexicon_sources)}
SHA256  : {sha256_file(TRAIN_V6_LEXICON_PATH)}

Règle fondamentale
-------------------
Aucune nouvelle donnée d'évaluation ne doit être
ajoutée rétroactivement au modèle, au Dataset V6 ou
aux lexiques figés avant la fin de cette campagne.

Pour les catégories new_* :
- source absente du corpus actuel ;
- source absente du lexique global ;
- source absente du lexique TRAIN-V6 ;
- traduction française documentée ;
- validation humaine recommandée.

Pour known_lexicon :
- la source peut appartenir au lexique figé ;
- la référence d'évaluation doit être vérifiée
  indépendamment afin d'éviter une simple copie
  circulaire de la traduction lexicale.

Tailles visées
--------------
Environ 300 à 500 exemples au total.

Catégories
----------
known_lexicon
new_single_word
new_phrase_short
new_phrase_medium
new_phrase_long
"""

    protocol_path.write_text(
        protocol_text.strip()
        + "\n",
        encoding="utf-8",
    )

    print()
    print("Campagne :", CAMPAIGN_NAME)

    print(
        "Dataset  :",
        dataset["name"],
    )

    print(
        "Modèle   :",
        MODEL_ID,
    )

    print(
        "Lexique global :",
        len(global_lexicon_sources),
    )

    print(
        "Lexique TRAIN  :",
        len(train_v6_lexicon_sources),
    )

    print()
    print(
        "Manifest :",
        manifest_path,
    )

    print(
        "Template :",
        template_path,
    )

    print(
        "Protocole:",
        protocol_path,
    )

    print()
    print("=" * 78)
    print(
        "ÉTAT EXPÉRIMENTAL FIGÉ"
    )
    print("=" * 78)


if __name__ == "__main__":
    main()