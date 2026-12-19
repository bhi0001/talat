from __future__ import annotations

import argparse
import csv
import json
import time
from collections import Counter
from pathlib import Path

from training.evaluate import compute_translation_metrics
from training.hybrid_inference import (
    load_lexicon,
    normalize_source,
)


PROJECT_ROOT = Path(__file__).resolve().parent.parent

DEFAULT_EVALUATION_CSV = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "evaluation_model_26_full"
    / "evaluation.csv"
)

DEFAULT_OUTPUT_DIR = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "hybrid_evaluation_model_26"
)


def parse_args():
    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — évaluation scientifique "
            "Transformer seul vs système hybride."
        )
    )

    parser.add_argument(
        "--evaluation-csv",
        type=Path,
        default=DEFAULT_EVALUATION_CSV,
        help=(
            "CSV de l'évaluation complète "
            "du Transformer."
        ),
    )

    parser.add_argument(
        "--output-dir",
        type=Path,
        default=DEFAULT_OUTPUT_DIR,
        help="Répertoire de sortie.",
    )

    return parser.parse_args()


def read_evaluation_csv(
    path: Path,
) -> list[dict[str, str]]:

    if not path.is_file():
        raise FileNotFoundError(
            f"Fichier d'évaluation introuvable : {path}"
        )

    with path.open(
        encoding="utf-8",
        newline="",
    ) as handle:

        reader = csv.DictReader(handle)

        rows = list(reader)

    if not rows:
        raise RuntimeError(
            "Le fichier d'évaluation est vide."
        )

    required_columns = {
        "evaluation_id",
        "corpus_entry_id",
        "source",
        "reference",
        "prediction",
    }

    missing = (
        required_columns
        - set(rows[0].keys())
    )

    if missing:
        raise RuntimeError(
            "Colonnes manquantes : "
            + ", ".join(
                sorted(missing)
            )
        )

    return rows


def build_hybrid_predictions(
    rows: list[dict[str, str]],
    lexicon: dict[str, str],
):
    results = []

    route_counter = Counter()

    for index, row in enumerate(
        rows,
        start=1,
    ):

        source = (
            row["source"]
            .strip()
        )

        reference = (
            row["reference"]
            .strip()
        )

        transformer_prediction = (
            row["prediction"]
            .strip()
        )

        normalized = normalize_source(
            source
        )

        source_tokens = (
            normalized.split()
        )

        lexicon_translation = None

        if (
            len(source_tokens) == 1
            and normalized in lexicon
        ):
            engine = "lexicon"

            lexicon_translation = (
                lexicon[normalized]
            )

            hybrid_prediction = (
                lexicon_translation
            )

        else:
            engine = "transformer"

            hybrid_prediction = (
                transformer_prediction
            )

        route_counter[engine] += 1

        changed = (
            hybrid_prediction
            != transformer_prediction
        )

        results.append(
            {
                "evaluation_id":
                    row["evaluation_id"],

                "corpus_entry_id":
                    row["corpus_entry_id"],

                "source":
                    source,

                "reference":
                    reference,

                "transformer_prediction":
                    transformer_prediction,

                "hybrid_prediction":
                    hybrid_prediction,

                "engine":
                    engine,

                "lexicon_translation":
                    lexicon_translation or "",

                "changed":
                    int(changed),

                "domain":
                    row.get(
                        "domain",
                        "",
                    ),

                "register":
                    row.get(
                        "register",
                        "",
                    ),

                "quality_score":
                    row.get(
                        "quality_score",
                        "",
                    ),
            }
        )

        if (
            index % 100 == 0
            or index == len(rows)
        ):
            print(
                f"\rÉvaluation hybride : "
                f"{index}/{len(rows)}",
                end="",
                flush=True,
            )

    print()

    return (
        results,
        route_counter,
    )


def compute_corpus_metrics(
    references: list[str],
    predictions: list[str],
) -> dict[str, float]:

    metrics = compute_translation_metrics(
        predictions,
        references,
    )

    return {
        "bleu":
            float(metrics["bleu"]),

        "chrf":
            float(metrics["chrf"]),

        "ter":
            float(metrics["ter"]),
    }


def metric_delta(
    baseline: dict[str, float],
    hybrid: dict[str, float],
):
    return {
        "bleu":
            hybrid["bleu"]
            - baseline["bleu"],

        "chrf":
            hybrid["chrf"]
            - baseline["chrf"],

        # Pour TER, une diminution est une amélioration.
        "ter":
            baseline["ter"]
            - hybrid["ter"],
    }


def write_csv(
    path: Path,
    rows: list[dict],
):
    if not rows:
        return

    with path.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as handle:

        writer = csv.DictWriter(
            handle,
            fieldnames=list(
                rows[0].keys()
            ),
        )

        writer.writeheader()
        writer.writerows(rows)


def main():

    args = parse_args()

    started_at = time.perf_counter()

    output_dir = (
        args.output_dir.resolve()
    )

    output_dir.mkdir(
        parents=True,
        exist_ok=True,
    )

    print("=" * 72)
    print(
        "KÉLOU — ÉVALUATION SCIENTIFIQUE "
        "DU SYSTÈME HYBRIDE"
    )
    print("=" * 72)

    print()
    print(
        "Évaluation source :",
        args.evaluation_csv.resolve(),
    )

    print(
        "Sortie            :",
        output_dir,
    )

    print()

    # ------------------------------------------------------------
    # Chargement de l'évaluation Transformer
    # ------------------------------------------------------------

    rows = read_evaluation_csv(
        args.evaluation_csv.resolve()
    )

    print(
        "Nombre d'exemples :",
        len(rows),
    )

    # ------------------------------------------------------------
    # Chargement lexique haute confiance
    # ------------------------------------------------------------

    lexicon = load_lexicon()

    print(
        "Entrées lexique   :",
        len(lexicon),
    )

    print()

    # ------------------------------------------------------------
    # Construction des prédictions hybrides
    # ------------------------------------------------------------

    (
        hybrid_rows,
        route_counter,
    ) = build_hybrid_predictions(
        rows,
        lexicon,
    )

    references = [
        row["reference"]
        for row in hybrid_rows
    ]

    transformer_predictions = [
        row["transformer_prediction"]
        for row in hybrid_rows
    ]

    hybrid_predictions = [
        row["hybrid_prediction"]
        for row in hybrid_rows
    ]

    # ------------------------------------------------------------
    # Métriques Transformer
    # ------------------------------------------------------------

    transformer_metrics = (
        compute_corpus_metrics(
            references,
            transformer_predictions,
        )
    )

    # ------------------------------------------------------------
    # Métriques système hybride
    # ------------------------------------------------------------

    hybrid_metrics = (
        compute_corpus_metrics(
            references,
            hybrid_predictions,
        )
    )

    deltas = metric_delta(
        transformer_metrics,
        hybrid_metrics,
    )

    total = len(hybrid_rows)

    lexicon_count = (
        route_counter["lexicon"]
    )

    transformer_count = (
        route_counter["transformer"]
    )

    changed_count = sum(
        int(row["changed"])
        for row in hybrid_rows
    )

    lexicon_rate = (
        100.0
        * lexicon_count
        / total
        if total
        else 0.0
    )

    transformer_rate = (
        100.0
        * transformer_count
        / total
        if total
        else 0.0
    )

    changed_rate = (
        100.0
        * changed_count
        / total
        if total
        else 0.0
    )

    duration = (
        time.perf_counter()
        - started_at
    )

    # ------------------------------------------------------------
    # Résumé JSON
    # ------------------------------------------------------------

    summary = {
        "system":
            "KELOU Hybrid",

        "evaluation_source":
            str(
                args.evaluation_csv.resolve()
            ),

        "test_examples":
            total,

        "lexicon_entries":
            len(lexicon),

        "routing": {
            "lexicon_count":
                lexicon_count,

            "lexicon_rate_percent":
                round(
                    lexicon_rate,
                    4,
                ),

            "transformer_count":
                transformer_count,

            "transformer_rate_percent":
                round(
                    transformer_rate,
                    4,
                ),

            "changed_predictions":
                changed_count,

            "changed_rate_percent":
                round(
                    changed_rate,
                    4,
                ),
        },

        "transformer_metrics":
            transformer_metrics,

        "hybrid_metrics":
            hybrid_metrics,

        "improvement": {
            "bleu_delta":
                deltas["bleu"],

            "chrf_delta":
                deltas["chrf"],

            "ter_reduction":
                deltas["ter"],
        },

        "duration_seconds":
            duration,
    }

    # ------------------------------------------------------------
    # Sauvegardes
    # ------------------------------------------------------------

    csv_path = (
        output_dir
        / "hybrid_evaluation.csv"
    )

    json_path = (
        output_dir
        / "summary.json"
    )

    write_csv(
        csv_path,
        hybrid_rows,
    )

    with json_path.open(
        "w",
        encoding="utf-8",
    ) as handle:

        json.dump(
            summary,
            handle,
            ensure_ascii=False,
            indent=2,
        )

    # ------------------------------------------------------------
    # Affichage scientifique
    # ------------------------------------------------------------

    print()
    print("=" * 72)
    print("RÉSULTATS")
    print("=" * 72)

    print()
    print(
        f"Test total                 : "
        f"{total}"
    )

    print(
        f"Route lexicale             : "
        f"{lexicon_count} "
        f"({lexicon_rate:.2f} %)"
    )

    print(
        f"Route Transformer          : "
        f"{transformer_count} "
        f"({transformer_rate:.2f} %)"
    )

    print(
        f"Prédictions modifiées      : "
        f"{changed_count} "
        f"({changed_rate:.2f} %)"
    )

    print()
    print("-" * 72)
    print("TRANSFORMER SEUL")
    print("-" * 72)

    print(
        f"BLEU                        : "
        f"{transformer_metrics['bleu']:.4f}"
    )

    print(
        f"chrF                        : "
        f"{transformer_metrics['chrf']:.4f}"
    )

    print(
        f"TER                         : "
        f"{transformer_metrics['ter']:.4f}"
    )

    print()
    print("-" * 72)
    print("KÉLOU HYBRID")
    print("-" * 72)

    print(
        f"BLEU                        : "
        f"{hybrid_metrics['bleu']:.4f}"
    )

    print(
        f"chrF                        : "
        f"{hybrid_metrics['chrf']:.4f}"
    )

    print(
        f"TER                         : "
        f"{hybrid_metrics['ter']:.4f}"
    )

    print()
    print("-" * 72)
    print("GAIN DU SYSTÈME HYBRIDE")
    print("-" * 72)

    print(
        f"Δ BLEU                      : "
        f"{deltas['bleu']:+.4f}"
    )

    print(
        f"Δ chrF                      : "
        f"{deltas['chrf']:+.4f}"
    )

    print(
        f"Réduction TER               : "
        f"{deltas['ter']:+.4f}"
    )

    print()
    print(
        f"Durée                       : "
        f"{duration:.2f} s"
    )

    print()
    print(
        "CSV                         :",
        csv_path,
    )

    print(
        "JSON                        :",
        json_path,
    )

    print()
    print("=" * 72)
    print("ÉVALUATION TERMINÉE")
    print("=" * 72)


if __name__ == "__main__":
    main()