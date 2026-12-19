from __future__ import annotations

import argparse
import json
import sqlite3
from pathlib import Path
from typing import Any

import sentencepiece as spm

from training.dataset import DEFAULT_DB_PATH


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — entraînement de tokenizers SentencePiece "
            "pour la source et le français."
        )
    )

    parser.add_argument(
        "--dataset-version-id",
        type=int,
        required=True,
    )

    parser.add_argument(
        "--db-path",
        type=Path,
        default=DEFAULT_DB_PATH,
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

    parser.add_argument(
        "--model-type",
        choices=[
            "bpe",
            "unigram",
        ],
        default="bpe",
    )

    parser.add_argument(
        "--character-coverage",
        type=float,
        default=1.0,
    )

    parser.add_argument(
        "--output-dir",
        type=Path,
        required=True,
    )

    return parser.parse_args()


def normalize_source(
    text: str,
) -> str:
    return " ".join(
        str(text or "")
        .strip()
        .lower()
        .replace("’", "'")
        .replace("‘", "'")
        .replace("`", "'")
        .split()
    )


def normalize_target(
    text: str,
) -> str:
    return " ".join(
        str(text or "")
        .strip()
        .replace("’", "'")
        .replace("‘", "'")
        .replace("`", "'")
        .split()
    )


def load_split(
    database_path: Path,
    dataset_version_id: int,
    split: str,
) -> list[dict[str, str]]:

    if not database_path.exists():
        raise FileNotFoundError(
            f"Base SQLite introuvable : {database_path}"
        )

    connection = sqlite3.connect(
        str(database_path)
    )

    connection.row_factory = sqlite3.Row

    try:
        rows = connection.execute(
            """
            SELECT
                ce.ar_td_latin,
                ce.fr
            FROM dataset_split_entries AS dse
            INNER JOIN corpus_entries AS ce
                ON ce.id = dse.corpus_entry_id
            WHERE dse.dataset_version_id = ?
              AND dse.split = ?
            ORDER BY dse.id ASC
            """,
            (
                dataset_version_id,
                split,
            ),
        ).fetchall()

    finally:
        connection.close()

    entries = []

    for row in rows:
        source = normalize_source(
            row["ar_td_latin"]
        )

        target = normalize_target(
            row["fr"]
        )

        if not source or not target:
            continue

        entries.append(
            {
                "source": source,
                "target": target,
            }
        )

    return entries


def write_training_text(
    entries: list[dict[str, str]],
    side: str,
    output_path: Path,
) -> None:

    with output_path.open(
        "w",
        encoding="utf-8",
    ) as file:

        for entry in entries:
            file.write(
                entry[side]
            )
            file.write("\n")


def train_sentencepiece(
    input_path: Path,
    model_prefix: Path,
    vocab_size: int,
    model_type: str,
    character_coverage: float,
) -> None:

    spm.SentencePieceTrainer.train(
        input=str(
            input_path
        ),

        model_prefix=str(
            model_prefix
        ),

        vocab_size=vocab_size,

        model_type=model_type,

        character_coverage=character_coverage,

        pad_id=0,
        unk_id=1,
        bos_id=2,
        eos_id=3,

        pad_piece="<pad>",
        unk_piece="<unk>",
        bos_piece="<sos>",
        eos_piece="<eos>",

        hard_vocab_limit=False,

        shuffle_input_sentence=True,

        input_sentence_size=0,

        normalization_rule_name="identity",

        remove_extra_whitespaces=True,
    )


def load_processor(
    model_path: Path,
) -> spm.SentencePieceProcessor:

    processor = (
        spm.SentencePieceProcessor()
    )

    loaded = processor.load(
        str(model_path)
    )

    if not loaded:
        raise RuntimeError(
            f"Impossible de charger : {model_path}"
        )

    return processor


def calculate_unk_statistics(
    processor: spm.SentencePieceProcessor,
    sentences: list[str],
) -> dict[str, Any]:

    total_pieces = 0
    unknown_pieces = 0
    affected_sentences = 0

    unk_id = processor.unk_id()

    for sentence in sentences:

        ids = processor.encode(
            sentence,
            out_type=int,
        )

        total_pieces += len(ids)

        sentence_unknown = sum(
            1
            for token_id in ids
            if token_id == unk_id
        )

        unknown_pieces += (
            sentence_unknown
        )

        if sentence_unknown > 0:
            affected_sentences += 1

    rate = (
        (
            unknown_pieces
            / total_pieces
            * 100
        )
        if total_pieces
        else 0.0
    )

    return {
        "total_pieces":
            total_pieces,

        "unknown_pieces":
            unknown_pieces,

        "unknown_rate_percent":
            rate,

        "affected_sentences":
            affected_sentences,
    }


def segmentation_example(
    processor: spm.SentencePieceProcessor,
    text: str,
) -> dict[str, Any]:

    return {
        "text":
            text,

        "pieces":
            processor.encode(
                text,
                out_type=str,
            ),

        "ids":
            processor.encode(
                text,
                out_type=int,
            ),
    }


def main() -> None:

    args = parse_args()

    output_dir = (
        args.output_dir
        .expanduser()
        .resolve()
    )

    output_dir.mkdir(
        parents=True,
        exist_ok=True,
    )

    train_entries = load_split(
        database_path=
            args.db_path,

        dataset_version_id=
            args.dataset_version_id,

        split="train",
    )

    validation_entries = load_split(
        database_path=
            args.db_path,

        dataset_version_id=
            args.dataset_version_id,

        split="validation",
    )

    test_entries = load_split(
        database_path=
            args.db_path,

        dataset_version_id=
            args.dataset_version_id,

        split="test",
    )

    if not train_entries:
        raise RuntimeError(
            "Le split train est vide."
        )

    source_train_path = (
        output_dir
        / "source_train.txt"
    )

    target_train_path = (
        output_dir
        / "target_train.txt"
    )

    write_training_text(
        train_entries,
        "source",
        source_train_path,
    )

    write_training_text(
        train_entries,
        "target",
        target_train_path,
    )

    source_prefix = (
        output_dir
        / "source"
    )

    target_prefix = (
        output_dir
        / "target"
    )

    print("=" * 76)
    print(
        "KÉLOU — ENTRAÎNEMENT SENTENCEPIECE"
    )
    print("=" * 76)

    print(
        "Dataset version           :",
        args.dataset_version_id,
    )

    print(
        "Train                     :",
        len(train_entries),
    )

    print(
        "Validation                :",
        len(validation_entries),
    )

    print(
        "Test                      :",
        len(test_entries),
    )

    print(
        "Type de modèle            :",
        args.model_type,
    )

    print(
        "Vocabulaire source demandé:",
        args.vocab_size_source,
    )

    print(
        "Vocabulaire cible demandé :",
        args.vocab_size_target,
    )

    print()
    print(
        "Entraînement tokenizer source..."
    )

    train_sentencepiece(
        input_path=
            source_train_path,

        model_prefix=
            source_prefix,

        vocab_size=
            args.vocab_size_source,

        model_type=
            args.model_type,

        character_coverage=
            args.character_coverage,
    )

    print(
        "Entraînement tokenizer cible..."
    )

    train_sentencepiece(
        input_path=
            target_train_path,

        model_prefix=
            target_prefix,

        vocab_size=
            args.vocab_size_target,

        model_type=
            args.model_type,

        character_coverage=
            args.character_coverage,
    )

    source_processor = (
        load_processor(
            output_dir
            / "source.model"
        )
    )

    target_processor = (
        load_processor(
            output_dir
            / "target.model"
        )
    )

    source_validation_stats = (
        calculate_unk_statistics(
            source_processor,
            [
                entry["source"]
                for entry
                in validation_entries
            ],
        )
    )

    source_test_stats = (
        calculate_unk_statistics(
            source_processor,
            [
                entry["source"]
                for entry
                in test_entries
            ],
        )
    )

    target_validation_stats = (
        calculate_unk_statistics(
            target_processor,
            [
                entry["target"]
                for entry
                in validation_entries
            ],
        )
    )

    target_test_stats = (
        calculate_unk_statistics(
            target_processor,
            [
                entry["target"]
                for entry
                in test_entries
            ],
        )
    )

    examples = [
        segmentation_example(
            source_processor,
            "ana machi bet ni noum",
        ),
        segmentation_example(
            source_processor,
            "ana jawabt al dars",
        ),
        segmentation_example(
            source_processor,
            "al soug ba'id min al qarya",
        ),
    ]

    metrics = {
        "dataset_version_id":
            args.dataset_version_id,

        "model_type":
            args.model_type,

        "source_vocab_size":
            source_processor.get_piece_size(),

        "target_vocab_size":
            target_processor.get_piece_size(),

        "source_validation":
            source_validation_stats,

        "source_test":
            source_test_stats,

        "target_validation":
            target_validation_stats,

        "target_test":
            target_test_stats,

        "examples":
            examples,
    }

    metrics_path = (
        output_dir
        / "tokenizer_metrics.json"
    )

    with metrics_path.open(
        "w",
        encoding="utf-8",
    ) as file:

        json.dump(
            metrics,
            file,
            ensure_ascii=False,
            indent=2,
        )

    print()
    print("=" * 76)
    print(
        "RÉSULTATS SENTENCEPIECE"
    )
    print("=" * 76)

    print(
        "Vocabulaire source réel  :",
        source_processor.get_piece_size(),
    )

    print(
        "Vocabulaire cible réel   :",
        target_processor.get_piece_size(),
    )

    print()

    print(
        "OOV source validation    : "
        f"{source_validation_stats['unknown_pieces']} / "
        f"{source_validation_stats['total_pieces']} "
        f"("
        f"{source_validation_stats['unknown_rate_percent']:.4f} %"
        f")"
    )

    print(
        "OOV source test          : "
        f"{source_test_stats['unknown_pieces']} / "
        f"{source_test_stats['total_pieces']} "
        f"("
        f"{source_test_stats['unknown_rate_percent']:.4f} %"
        f")"
    )

    print(
        "OOV cible validation     : "
        f"{target_validation_stats['unknown_pieces']} / "
        f"{target_validation_stats['total_pieces']} "
        f"("
        f"{target_validation_stats['unknown_rate_percent']:.4f} %"
        f")"
    )

    print(
        "OOV cible test           : "
        f"{target_test_stats['unknown_pieces']} / "
        f"{target_test_stats['total_pieces']} "
        f"("
        f"{target_test_stats['unknown_rate_percent']:.4f} %"
        f")"
    )

    print()
    print("EXEMPLES DE SEGMENTATION")
    print("-" * 76)

    for example in examples:

        print(
            "Texte  :",
            example["text"],
        )

        print(
            "Pieces :",
            example["pieces"],
        )

        print()

    print(
        "Fichiers générés :"
    )

    print(
        " -",
        output_dir
        / "source.model"
    )

    print(
        " -",
        output_dir
        / "source.vocab"
    )

    print(
        " -",
        output_dir
        / "target.model"
    )

    print(
        " -",
        output_dir
        / "target.vocab"
    )

    print(
        " -",
        metrics_path
    )

    print("=" * 76)


if __name__ == "__main__":
    main()