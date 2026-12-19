from __future__ import annotations

import argparse
import csv
import json
import sqlite3
import time
from pathlib import Path

import torch
from sacrebleu.metrics import BLEU, CHRF, TER

from training.evaluate import compute_translation_metrics
from training.inference import (
    build_inference_model,
    load_checkpoint,
    load_tokenizers,
    tokenizer_name,
    translate_text,
)


PROJECT_ROOT = Path(__file__).resolve().parent.parent


def parse_args():
    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — évaluation automatique d'un modèle "
            "sur le split test d'un dataset."
        )
    )

    parser.add_argument(
        "--model-dir",
        required=True,
        help=(
            "Répertoire contenant best_model.pt "
            "(ex: training/output/model_25)."
        ),
    )

    parser.add_argument(
        "--dataset-version-id",
        type=int,
        required=True,
    )

    parser.add_argument(
        "--db-path",
        default="database/database.sqlite",
    )

    parser.add_argument(
        "--split",
        choices=[
            "train",
            "validation",
            "test",
        ],
        default="test",
    )

    parser.add_argument(
        "--decoding",
        choices=[
            "greedy",
            "beam",
        ],
        default="greedy",
    )

    parser.add_argument(
        "--beam-size",
        type=int,
        default=5,
    )

    parser.add_argument(
        "--length-penalty",
        type=float,
        default=0.8,
    )

    parser.add_argument(
        "--no-repeat-ngram-size",
        type=int,
        default=3,
    )

    parser.add_argument(
        "--max-length",
        type=int,
        default=None,
    )

    parser.add_argument(
        "--device",
        choices=[
            "auto",
            "cpu",
            "cuda",
        ],
        default="auto",
    )

    parser.add_argument(
        "--limit",
        type=int,
        default=None,
        help=(
            "Nombre maximal de phrases. "
            "Sans cette option, tout le split est évalué."
        ),
    )

    parser.add_argument(
        "--output-dir",
        default="training/output/evaluation_model_25",
    )

    return parser.parse_args()


def resolve_path(path: str) -> Path:
    value = Path(path)

    if value.is_absolute():
        return value

    return PROJECT_ROOT / value


def resolve_device(name: str) -> torch.device:
    if name == "cpu":
        return torch.device("cpu")

    if name == "cuda":
        if not torch.cuda.is_available():
            raise RuntimeError(
                "CUDA demandé mais aucun GPU CUDA n'est disponible."
            )

        return torch.device("cuda")

    if torch.cuda.is_available():
        return torch.device("cuda")

    return torch.device("cpu")


def load_test_entries(
    db_path: Path,
    dataset_version_id: int,
    split: str,
    limit: int | None,
) -> list[dict]:

    if not db_path.is_file():
        raise FileNotFoundError(
            f"Base SQLite introuvable : {db_path}"
        )

    connection = sqlite3.connect(
        str(db_path)
    )

    connection.row_factory = sqlite3.Row

    try:
        sql = """
            SELECT
                ce.id AS corpus_entry_id,
                ce.ar_td_latin AS source,
                ce.fr AS reference,
                ce.domain AS domain,
                ce.register AS register,
                ce.quality_score AS quality_score
            FROM dataset_split_entries AS dse
            INNER JOIN corpus_entries AS ce
                ON ce.id = dse.corpus_entry_id
            WHERE dse.dataset_version_id = ?
              AND dse.split = ?
            ORDER BY dse.id
        """

        parameters: list = [
            dataset_version_id,
            split,
        ]

        if limit is not None:
            if limit < 1:
                raise ValueError(
                    "--limit doit être supérieur à zéro."
                )

            sql += " LIMIT ?"

            parameters.append(
                limit
            )

        rows = connection.execute(
            sql,
            parameters,
        ).fetchall()

        return [
            dict(row)
            for row in rows
        ]

    finally:
        connection.close()


def sentence_metrics(
    hypothesis: str,
    reference: str,
) -> dict[str, float]:

    bleu = BLEU().sentence_score(
        hypothesis,
        [reference],
    )

    chrf = CHRF().sentence_score(
        hypothesis,
        [reference],
    )

    ter = TER().sentence_score(
        hypothesis,
        [reference],
    )

    return {
        "bleu": round(
            float(bleu.score),
            4,
        ),
        "chrf": round(
            float(chrf.score),
            4,
        ),
        "ter": round(
            float(ter.score),
            4,
        ),
    }


def qualitative_category(
    chrf: float,
) -> str:
    """
    Catégorisation indicative uniquement.

    Elle ne remplace pas l'évaluation humaine.
    """

    if chrf >= 70:
        return "excellent"

    if chrf >= 50:
        return "bon"

    if chrf >= 30:
        return "acceptable"

    return "faible"


def save_csv(
    path: Path,
    rows: list[dict],
) -> None:

    path.parent.mkdir(
        parents=True,
        exist_ok=True,
    )

    fieldnames = [
        "evaluation_id",
        "corpus_entry_id",
        "source",
        "reference",
        "prediction",
        "bleu",
        "chrf",
        "ter",
        "category",
        "duration_seconds",
        "domain",
        "register",
        "quality_score",
    ]

    with path.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as file:

        writer = csv.DictWriter(
            file,
            fieldnames=fieldnames,
        )

        writer.writeheader()

        writer.writerows(
            rows
        )


def main():
    args = parse_args()

    model_dir = resolve_path(
        args.model_dir
    )

    db_path = resolve_path(
        args.db_path
    )

    output_dir = resolve_path(
        args.output_dir
    )

    output_dir.mkdir(
        parents=True,
        exist_ok=True,
    )

    if args.beam_size < 1:
        raise ValueError(
            "--beam-size doit être supérieur ou égal à 1."
        )

    if args.length_penalty < 0:
        raise ValueError(
            "--length-penalty doit être supérieur ou égal à 0."
        )

    if args.no_repeat_ngram_size < 0:
        raise ValueError(
            "--no-repeat-ngram-size doit être supérieur ou égal à 0."
        )

    device = resolve_device(
        args.device
    )

    print("=" * 80)
    print("KÉLOU — ÉVALUATION DU JEU DE TEST")
    print("=" * 80)

    print(
        "Modèle       :",
        model_dir,
    )

    print(
        "Dataset      :",
        args.dataset_version_id,
    )

    print(
        "Split        :",
        args.split,
    )

    print(
        "Décodage     :",
        args.decoding,
    )

    print(
        "Device       :",
        device,
    )

    print()

    # ------------------------------------------------------------------
    # Chargement unique du checkpoint
    # ------------------------------------------------------------------

    checkpoint = load_checkpoint(
        model_dir,
        device,
    )

    # ------------------------------------------------------------------
    # Chargement unique des tokenizers
    # ------------------------------------------------------------------

    (
        source_vocabulary,
        target_vocabulary,
    ) = load_tokenizers(
        checkpoint
    )

    print(
        "Tokenizer source :",
        tokenizer_name(
            source_vocabulary
        ),
    )

    print(
        "Tokenizer cible  :",
        tokenizer_name(
            target_vocabulary
        ),
    )

    print(
        "Vocab source     :",
        len(
            source_vocabulary
        ),
    )

    print(
        "Vocab cible      :",
        len(
            target_vocabulary
        ),
    )

    # ------------------------------------------------------------------
    # Reconstruction unique du Transformer
    # ------------------------------------------------------------------

    model = build_inference_model(
        checkpoint,
        source_vocabulary,
        target_vocabulary,
        device,
    )

    configuration = checkpoint.get(
        "configuration",
        {},
    )

    if args.max_length is not None:
        max_length = args.max_length
    else:
        max_length = int(
            configuration.get(
                "max_translation_length",
                80,
            )
        )

    print(
        "Max length       :",
        max_length,
    )

    # ------------------------------------------------------------------
    # Dataset test
    # ------------------------------------------------------------------

    entries = load_test_entries(
        db_path=db_path,
        dataset_version_id=
            args.dataset_version_id,
        split=args.split,
        limit=args.limit,
    )

    total = len(
        entries
    )

    if total == 0:
        raise RuntimeError(
            "Aucune entrée trouvée pour cette configuration."
        )

    print(
        "Phrases         :",
        total,
    )

    print("=" * 80)

    hypotheses: list[str] = []
    references: list[str] = []
    detailed_rows: list[dict] = []

    global_start = time.perf_counter()

    # ------------------------------------------------------------------
    # Inférence
    # ------------------------------------------------------------------

    for index, entry in enumerate(
        entries,
        start=1,
    ):
        source = str(
            entry["source"]
        ).strip()

        reference = str(
            entry["reference"]
        ).strip()

        start = time.perf_counter()

        prediction, _ = translate_text(
            model=model,
            text=source,
            source_vocabulary=
                source_vocabulary,
            target_vocabulary=
                target_vocabulary,
            device=device,
            max_length=max_length,
            decoding=args.decoding,
            beam_size=args.beam_size,
            length_penalty=
                args.length_penalty,
            no_repeat_ngram_size=
                args.no_repeat_ngram_size,
        )

        duration = (
            time.perf_counter()
            - start
        )

        prediction = (
            prediction.strip()
        )

        metrics = sentence_metrics(
            prediction,
            reference,
        )

        hypotheses.append(
            prediction
        )

        references.append(
            reference
        )

        detailed_rows.append(
            {
                "evaluation_id":
                    index,

                "corpus_entry_id":
                    entry[
                        "corpus_entry_id"
                    ],

                "source":
                    source,

                "reference":
                    reference,

                "prediction":
                    prediction,

                "bleu":
                    metrics["bleu"],

                "chrf":
                    metrics["chrf"],

                "ter":
                    metrics["ter"],

                "category":
                    qualitative_category(
                        metrics["chrf"]
                    ),

                "duration_seconds":
                    round(
                        duration,
                        6,
                    ),

                "domain":
                    entry.get(
                        "domain"
                    ),

                "register":
                    entry.get(
                        "register"
                    ),

                "quality_score":
                    entry.get(
                        "quality_score"
                    ),
            }
        )

        if (
            index == 1
            or index % 25 == 0
            or index == total
        ):
            elapsed = (
                time.perf_counter()
                - global_start
            )

            print(
                f"[{index}/{total}] "
                f"{elapsed:.1f}s — "
                f"chrF phrase="
                f"{metrics['chrf']:.2f}"
            )

    # ------------------------------------------------------------------
    # Métriques corpus
    # ------------------------------------------------------------------

    corpus_metrics = (
        compute_translation_metrics(
            hypotheses,
            references,
        )
    )

    total_duration = (
        time.perf_counter()
        - global_start
    )

    mean_duration = (
        total_duration / total
    )

    categories = {
        "excellent": 0,
        "bon": 0,
        "acceptable": 0,
        "faible": 0,
    }

    for row in detailed_rows:
        categories[
            row["category"]
        ] += 1

    # ------------------------------------------------------------------
    # Meilleurs / pires exemples selon chrF
    # ------------------------------------------------------------------

    sorted_rows = sorted(
        detailed_rows,
        key=lambda row: row["chrf"],
        reverse=True,
    )

    best_examples = (
        sorted_rows[:20]
    )

    worst_examples = (
        sorted_rows[-20:]
    )

    # ------------------------------------------------------------------
    # JSON
    # ------------------------------------------------------------------

    payload = {
        "configuration": {
            "model_dir":
                str(model_dir),

            "dataset_version_id":
                args.dataset_version_id,

            "split":
                args.split,

            "decoding":
                args.decoding,

            "beam_size":
                args.beam_size
                if args.decoding
                == "beam"
                else None,

            "length_penalty":
                args.length_penalty
                if args.decoding
                == "beam"
                else None,

            "no_repeat_ngram_size":
                args.no_repeat_ngram_size
                if args.decoding
                == "beam"
                else None,

            "device":
                str(device),

            "tokenizer":
                tokenizer_name(
                    source_vocabulary
                ),

            "source_vocab_size":
                len(
                    source_vocabulary
                ),

            "target_vocab_size":
                len(
                    target_vocabulary
                ),

            "sentence_count":
                total,

            "max_length":
                max_length,
        },

        "corpus_metrics":
            corpus_metrics,

        "timing": {
            "total_seconds":
                round(
                    total_duration,
                    4,
                ),

            "mean_seconds_per_sentence":
                round(
                    mean_duration,
                    6,
                ),
        },

        "categories":
            categories,

        "best_examples":
            best_examples,

        "worst_examples":
            worst_examples,

        "results":
            detailed_rows,
    }

    json_path = (
        output_dir
        / "evaluation.json"
    )

    with json_path.open(
        "w",
        encoding="utf-8",
    ) as file:

        json.dump(
            payload,
            file,
            ensure_ascii=False,
            indent=2,
        )

    # ------------------------------------------------------------------
    # CSV
    # ------------------------------------------------------------------

    csv_path = (
        output_dir
        / "evaluation.csv"
    )

    save_csv(
        csv_path,
        detailed_rows,
    )

    # ------------------------------------------------------------------
    # Résumé console
    # ------------------------------------------------------------------

    print()
    print("=" * 80)
    print("ÉVALUATION TERMINÉE")
    print("=" * 80)

    print(
        "BLEU :",
        corpus_metrics[
            "bleu"
        ],
    )

    print(
        "chrF :",
        corpus_metrics[
            "chrf"
        ],
    )

    print(
        "TER  :",
        corpus_metrics[
            "ter"
        ],
    )

    print(
        "Durée totale :",
        round(
            total_duration,
            2,
        ),
        "s",
    )

    print(
        "Temps moyen  :",
        round(
            mean_duration,
            4,
        ),
        "s / phrase",
    )

    print(
        "Excellent    :",
        categories[
            "excellent"
        ],
    )

    print(
        "Bon          :",
        categories[
            "bon"
        ],
    )

    print(
        "Acceptable   :",
        categories[
            "acceptable"
        ],
    )

    print(
        "Faible       :",
        categories[
            "faible"
        ],
    )

    print(
        "JSON :",
        json_path,
    )

    print(
        "CSV  :",
        csv_path,
    )

    print("=" * 80)


if __name__ == "__main__":
    main()