from __future__ import annotations

import argparse
import csv
import hashlib
import json
from datetime import datetime, timezone
from pathlib import Path

from training.subword_tokenizer import (
    normalize_source,
    normalize_target,
    train_sentencepiece,
)

PROJECT_ROOT = Path(__file__).resolve().parent.parent

DEFAULT_TRAIN_CSV = (
    Path.home()
    / "Téléchargements"
    / "kÉlou-20261015-093319_train.csv"
)

DEFAULT_OUTPUT_DIR = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "kelou_tokenizers_v7"
)

EXPECTED_ROWS = 14284


def sha256_file(path: Path) -> str:
    digest = hashlib.sha256()

    with path.open("rb") as file:
        for block in iter(lambda: file.read(1024 * 1024), b""):
            digest.update(block)

    return digest.hexdigest()


def load_train(path: Path) -> list[dict[str, str]]:
    if not path.is_file():
        raise FileNotFoundError(f"Train V7 introuvable : {path}")

    with path.open(encoding="utf-8-sig", newline="") as file:
        reader = csv.DictReader(file, delimiter=";")

        if not reader.fieldnames:
            raise RuntimeError("En-tête CSV manquant.")

        required = {"ar_td_latin", "fr"}

        if not required.issubset(reader.fieldnames):
            raise RuntimeError(
                "Colonnes obligatoires manquantes : "
                + ", ".join(sorted(required - set(reader.fieldnames)))
            )

        entries = []

        for number, row in enumerate(reader, start=2):
            source = normalize_source(row.get("ar_td_latin"))
            target = normalize_target(row.get("fr"))

            if not source or not target:
                raise RuntimeError(
                    f"Texte source ou cible vide à la ligne {number}."
                )

            entries.append({
                "source": source,
                "target": target,
            })

    if len(entries) != EXPECTED_ROWS:
        raise RuntimeError(
            f"Train V7 : {len(entries)} paires trouvées, "
            f"{EXPECTED_ROWS} attendues."
        )

    return entries


def main() -> None:
    parser = argparse.ArgumentParser(
        description="KÉLOU V7 — préparation SentencePiece sur Train uniquement"
    )

    parser.add_argument(
        "--train-csv",
        type=Path,
        default=DEFAULT_TRAIN_CSV,
    )

    parser.add_argument(
        "--output-dir",
        type=Path,
        default=DEFAULT_OUTPUT_DIR,
    )

    parser.add_argument(
        "--vocab-size-source",
        type=int,
        default=2000,
    )

    parser.add_argument(
        "--vocab-size-target",
        type=int,
        default=2000,
    )

    args = parser.parse_args()

    train_path = args.train_csv.expanduser().resolve()
    output_dir = args.output_dir.expanduser().resolve()

    # Vérifier les données avant de créer les fichiers.
    entries = load_train(train_path)

    if args.vocab_size_source < 10 or args.vocab_size_target < 10:
        raise ValueError("Les vocabulaires doivent contenir au moins 10 unités.")

    if output_dir.exists():
        raise FileExistsError(
            "Le répertoire de sortie existe déjà. "
            f"Modification refusée : {output_dir}"
        )

    output_dir.mkdir(parents=True, exist_ok=False)

    source_text = output_dir / "source_train.txt"
    target_text = output_dir / "target_train.txt"

    with source_text.open("x", encoding="utf-8") as file:
        for entry in entries:
            file.write(entry["source"] + "\n")

    with target_text.open("x", encoding="utf-8") as file:
        for entry in entries:
            file.write(entry["target"] + "\n")

    source_prefix = output_dir / "source_v7"
    target_prefix = output_dir / "target_v7"

    train_sentencepiece(
        input_path=source_text,
        model_prefix=source_prefix,
        vocab_size=args.vocab_size_source,
        model_type="bpe",
        character_coverage=1.0,
    )

    train_sentencepiece(
        input_path=target_text,
        model_prefix=target_prefix,
        vocab_size=args.vocab_size_target,
        model_type="bpe",
        character_coverage=1.0,
    )

    metadata = {
        "dataset": "KÉLOU-V7",
        "source_split": "train",
        "train_csv": str(train_path),
        "train_sha256": sha256_file(train_path),
        "train_pairs": len(entries),
        "tokenizer_type": "sentencepiece",
        "model_type": "bpe",
        "vocab_size_source": args.vocab_size_source,
        "vocab_size_target": args.vocab_size_target,
        "source_model": str(source_prefix) + ".model",
        "target_model": str(target_prefix) + ".model",
        "created_at_utc": datetime.now(timezone.utc).isoformat(),
    }

    metadata_path = output_dir / "metadata.json"

    with metadata_path.open("x", encoding="utf-8") as file:
        json.dump(metadata, file, ensure_ascii=False, indent=2)

    print("=" * 65)
    print("KÉLOU V7 — TOKENIZERS SENTENCEPIECE")
    print("=" * 65)
    print("Train :", len(entries), "paires")
    print("Source :", metadata["source_model"])
    print("Cible :", metadata["target_model"])
    print("SHA256 Train :", metadata["train_sha256"])
    print("Métadonnées :", metadata_path)
    print("Préparation terminée.")


if __name__ == "__main__":
    main()
