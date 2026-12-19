from __future__ import annotations

import argparse
import csv
import hashlib
import json
import math
import time
from datetime import datetime, timezone
from pathlib import Path

import torch
import torch.nn as nn
from torch.utils.data import DataLoader

from training.dataset import (
    SentencePieceVocabulary,
    TranslationDataset,
    TranslationCollator,
)
from training.train import (
    build_model,
    train_epoch,
    evaluate_loss,
    save_checkpoint,
)
from training.utils import set_seed


PROJECT_ROOT = Path(__file__).resolve().parent.parent
DOWNLOADS = Path.home() / "Téléchargements"

DEFAULT_TRAIN = DOWNLOADS / "kÉlou-20261015-093319_train.csv"
DEFAULT_VALIDATION = DOWNLOADS / "kÉlou-20261015-093319_validation.csv"

TOKENIZER_DIR = (
    PROJECT_ROOT / "training" / "output" / "kelou_tokenizers_v7"
)

DEFAULT_OUTPUT = (
    PROJECT_ROOT / "training" / "output" / "kelou_transformer_v7_reconstitue"
)

EXPECTED_TRAIN = 14284
EXPECTED_VALIDATION = 1785


def sha256_file(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as stream:
        for block in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(block)
    return digest.hexdigest()


def load_csv(path: Path, expected: int, split: str) -> list[dict]:
    if not path.is_file():
        raise FileNotFoundError(f"{split} introuvable : {path}")

    entries = []

    with path.open("r", encoding="utf-8-sig", newline="") as stream:
        reader = csv.DictReader(stream, delimiter=";")

        if not reader.fieldnames:
            raise ValueError(f"En-tête manquant : {path}")

        required = {"ar_td_latin", "fr"}
        missing = required - set(reader.fieldnames)

        if missing:
            raise ValueError(
                f"Colonnes manquantes dans {split} : {sorted(missing)}"
            )

        for line_number, row in enumerate(reader, start=2):
            source = (row.get("ar_td_latin") or "").strip()
            target = (row.get("fr") or "").strip()

            if not source or not target:
                raise ValueError(
                    f"{split} : texte vide à la ligne {line_number}"
                )

            entries.append({
                "corpus_entry_id": line_number - 1,
                "source": source,
                "target": target,
            })

    if len(entries) != expected:
        raise ValueError(
            f"{split} : {len(entries)} lignes, {expected} attendues"
        )

    return entries


def build_loader(
    entries: list[dict],
    source_vocab,
    target_vocab,
    batch_size: int,
    shuffle: bool,
):
    dataset = TranslationDataset(
        entries,
        source_vocab,
        target_vocab,
    )

    collator = TranslationCollator(
        source_pad_index=source_vocab.pad_index,
        target_pad_index=target_vocab.pad_index,
    )

    return DataLoader(
        dataset,
        batch_size=batch_size,
        shuffle=shuffle,
        collate_fn=collator,
        num_workers=0,
    )


def main() -> None:
    parser = argparse.ArgumentParser(
        description="KÉLOU V7 RECONSTITUÉ — entraînement Transformer sur CSV"
    )

    parser.add_argument("--train-csv", type=Path, default=DEFAULT_TRAIN)
    parser.add_argument(
        "--validation-csv",
        type=Path,
        default=DEFAULT_VALIDATION,
    )
    parser.add_argument("--output-dir", type=Path, default=DEFAULT_OUTPUT)

    parser.add_argument("--epochs", type=int, default=20)
    parser.add_argument("--batch-size", type=int, default=32)
    parser.add_argument("--learning-rate", type=float, default=0.0001)
    parser.add_argument("--embedding-dim", type=int, default=256)
    parser.add_argument("--hidden-dim", type=int, default=512)
    parser.add_argument("--num-layers", type=int, default=2)
    parser.add_argument("--num-heads", type=int, default=8)
    parser.add_argument("--dropout", type=float, default=0.1)
    parser.add_argument("--seed", type=int, default=2026)
    parser.add_argument("--teacher-forcing", type=float, default=1.0)
    parser.add_argument("--device", choices=["auto", "cpu", "cuda"], default="cpu")

    parser.add_argument(
        "--source-tokenizer-model",
        type=Path,
        default=TOKENIZER_DIR / "source_v7.model",
    )
    parser.add_argument(
        "--target-tokenizer-model",
        type=Path,
        default=TOKENIZER_DIR / "target_v7.model",
    )

    args = parser.parse_args()
    if __import__("os").environ.get("KELOU_ALLOW_RECONSTRUCTED_TRAINING") != "1":
        raise SystemExit("Entraînement reconstitué désactivé : validation scientifique préalable requise.")

    # Compatibilité avec les fonctions historiques.
    args.architecture = "transformer"
    args.tokenizer = "sentencepiece"

    if args.epochs < 1 or args.batch_size < 1:
        raise ValueError("epochs et batch-size doivent être positifs.")

    if args.learning_rate <= 0:
        raise ValueError("learning-rate doit être positif.")

    if args.embedding_dim % args.num_heads != 0:
        raise ValueError(
            "embedding-dim doit être divisible par num-heads."
        )

    train_path = args.train_csv.expanduser().resolve()
    validation_path = args.validation_csv.expanduser().resolve()
    output_dir = args.output_dir.expanduser().resolve()

    source_model = args.source_tokenizer_model.expanduser().resolve()
    target_model = args.target_tokenizer_model.expanduser().resolve()

    if train_path == validation_path:
        raise ValueError("Train et Validation doivent être distincts.")

    if not source_model.is_file() or not target_model.is_file():
        raise FileNotFoundError("Tokenizers SentencePiece introuvables.")

    if output_dir.exists():
        raise FileExistsError(
            f"Répertoire déjà existant : {output_dir}. "
            "Aucun écrasement autorisé."
        )

    print("Chargement de Train et Validation...")
    train_entries = load_csv(train_path, EXPECTED_TRAIN, "Train")
    validation_entries = load_csv(
        validation_path, EXPECTED_VALIDATION, "Validation"
    )

    set_seed(args.seed)

    if args.device == "cuda" and not torch.cuda.is_available():
        raise RuntimeError("CUDA demandé mais indisponible.")

    device_name = (
        "cuda"
        if args.device == "auto" and torch.cuda.is_available()
        else "cpu" if args.device == "auto" else args.device
    )
    device = torch.device(device_name)

    source_vocab = SentencePieceVocabulary(
        source_model,
        lowercase=True,
        side="source",
    )
    target_vocab = SentencePieceVocabulary(
        target_model,
        lowercase=False,
        side="target",
    )

    train_loader = build_loader(
        train_entries, source_vocab, target_vocab,
        args.batch_size, shuffle=True,
    )
    validation_loader = build_loader(
        validation_entries, source_vocab, target_vocab,
        args.batch_size, shuffle=False,
    )

    model = build_model(
        source_vocab,
        target_vocab,
        args,
        device,
    )

    criterion = nn.CrossEntropyLoss(
        ignore_index=target_vocab.pad_index
    )

    optimizer = torch.optim.Adam(
        model.parameters(),
        lr=args.learning_rate,
    )

    # Création uniquement après validation des entrées.
    output_dir.mkdir(parents=True, exist_ok=False)

    best_model_path = output_dir / "best_model.pt"
    history = []
    best_validation_loss = math.inf
    best_epoch = None
    start_time = time.time()

    metadata = {
        "dataset": "KÉLOU-V7-RECONSTITUE",
        "architecture": "transformer",
        "train_pairs": len(train_entries),
        "validation_pairs": len(validation_entries),
        "test_used": False,
        "train_csv": str(train_path),
        "validation_csv": str(validation_path),
        "train_sha256": sha256_file(train_path),
        "validation_sha256": sha256_file(validation_path),
        "source_tokenizer_model": str(source_model),
        "target_tokenizer_model": str(target_model),
        "device": str(device),
        "created_at_utc": datetime.now(timezone.utc).isoformat(),
        "configuration": {
            key: str(value) if isinstance(value, Path) else value
            for key, value in vars(args).items()
        },
    }

    with (output_dir / "metadata.json").open("x", encoding="utf-8") as stream:
        json.dump(metadata, stream, ensure_ascii=False, indent=2)

    print("=" * 65)
    print("KÉLOU V7 — ENTRAÎNEMENT TRANSFORMER")
    print("=" * 65)
    print("Train :", len(train_entries))
    print("Validation :", len(validation_entries))
    print("Device :", device)
    print("Paramètres :", sum(p.numel() for p in model.parameters()))
    print("Sortie :", output_dir)

    for epoch in range(1, args.epochs + 1):
        epoch_start = time.time()

        training_loss = train_epoch(
            model=model,
            loader=train_loader,
            optimizer=optimizer,
            criterion=criterion,
            device=device,
            teacher_forcing=args.teacher_forcing,
        )

        validation_loss = evaluate_loss(
            model=model,
            loader=validation_loader,
            criterion=criterion,
            device=device,
        )

        duration = time.time() - epoch_start

        history.append({
            "epoch": epoch,
            "training_loss": training_loss,
            "validation_loss": validation_loss,
            "duration_seconds": duration,
        })

        print(
            f"Epoch {epoch:02d}/{args.epochs:02d}"
            f" | train={training_loss:.4f}"
            f" | val={validation_loss:.4f}"
            f" | {duration:.1f}s",
            flush=True,
        )

        if validation_loss < best_validation_loss:
            best_validation_loss = validation_loss
            best_epoch = epoch

            save_checkpoint(
                path=best_model_path,
                model=model,
                optimizer=optimizer,
                epoch=epoch,
                validation_loss=validation_loss,
                args=args,
                source_vocab=source_vocab,
                target_vocab=target_vocab,
            )

            print("  -> Meilleur checkpoint sauvegardé.", flush=True)

        # Sauvegarde de l'historique à chaque époque.
        with (output_dir / "history.json").open(
            "w", encoding="utf-8"
        ) as stream:
            json.dump(history, stream, ensure_ascii=False, indent=2)

    summary = {
        "best_epoch": best_epoch,
        "best_validation_loss": best_validation_loss,
        "completed_epochs": len(history),
        "duration_seconds": time.time() - start_time,
        "checkpoint": str(best_model_path),
        "test_used": False,
    }

    with (output_dir / "summary.json").open(
        "x", encoding="utf-8"
    ) as stream:
        json.dump(summary, stream, ensure_ascii=False, indent=2)

    print("\nEntraînement terminé.")
    print("Meilleure époque :", best_epoch)
    print("Meilleure perte de validation :", best_validation_loss)
    print("Checkpoint :", best_model_path)
    print("Test V7 : non utilisé.")


if __name__ == "__main__":
    main()
