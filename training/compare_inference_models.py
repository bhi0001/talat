from __future__ import annotations

import argparse
import json
import subprocess
import sys
from pathlib import Path


DEFAULT_SENTENCES = [
    "ana jawabt al dars",
    "ana machi bet ni noum",
    "al soug ba'id min al qarya",
    "alhamdulillah ana bikhayr wa anta",
    "hal yumkin an tuqallil al siir qalilan",
    "kam al majmu' kulluhu",
    "kam muddat tasdid al qard",
    "ana daayir shahadat sukun",
    "ashkuruka ala hadha al sharh",
    "nahnu fi khidmatik wa natamanna laka al tawfiq",
]


# =============================================================================
# Arguments
# =============================================================================

def parse_args():

    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — comparaison qualitative "
            "WORD vs BPE greedy vs BPE beam."
        )
    )

    parser.add_argument(
        "--old-model-dir",
        default="training/output/model_6",
        help="Répertoire de l'ancien modèle WORD.",
    )

    parser.add_argument(
        "--new-model-dir",
        default="training/output/transformer_v4_bpe_20e",
        help="Répertoire du nouveau Transformer BPE.",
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
        "--output",
        default=(
            "training/output/"
            "model_comparison_word_bpe_beam.json"
        ),
    )

    return parser.parse_args()


# =============================================================================
# Inférence
# =============================================================================

def run_inference(
    model_dir: str,
    text: str,
    *,
    decoding: str = "greedy",
    beam_size: int = 5,
    length_penalty: float = 0.8,
    no_repeat_ngram_size: int = 3,
):

    command = [
        sys.executable,
        "-m",
        "training.inference",

        "--model-dir",
        model_dir,

        "--text",
        text,

        "--decoding",
        decoding,

        "--json-only",
    ]

    if decoding == "beam":

        command.extend(
            [
                "--beam-size",
                str(
                    beam_size
                ),

                "--length-penalty",
                str(
                    length_penalty
                ),

                "--no-repeat-ngram-size",
                str(
                    no_repeat_ngram_size
                ),
            ]
        )

    completed = subprocess.run(
        command,
        capture_output=True,
        text=True,
    )

    stdout = (
        completed.stdout
        .strip()
    )

    stderr = (
        completed.stderr
        .strip()
    )

    if completed.returncode != 0:

        return {
            "success":
                False,

            "decoding":
                decoding,

            "error":
                stderr
                or stdout,
        }

    try:

        result = json.loads(
            stdout
        )

    except json.JSONDecodeError:

        return {
            "success":
                False,

            "decoding":
                decoding,

            "error":
                (
                    "Sortie JSON invalide : "
                    + stdout
                ),
        }

    return result


# =============================================================================
# Helpers affichage
# =============================================================================

def result_text(
    result: dict,
) -> str:

    if result.get(
        "success"
    ):

        return str(
            result.get(
                "translation",
                "",
            )
        )

    return (
        "ERREUR : "
        + str(
            result.get(
                "error",
                "Erreur inconnue",
            )
        )
    )


def result_duration(
    result: dict,
) -> str:

    duration = result.get(
        "inference_duration_seconds"
    )

    if duration is None:
        return "n/a"

    try:

        return (
            f"{float(duration):.4f} s"
        )

    except (
        TypeError,
        ValueError,
    ):

        return str(
            duration
        )


# =============================================================================
# Main
# =============================================================================

def main():

    args = parse_args()

    old_dir = Path(
        args.old_model_dir
    )

    new_dir = Path(
        args.new_model_dir
    )

    if not old_dir.exists():

        raise FileNotFoundError(
            "Ancien modèle introuvable : "
            f"{old_dir}"
        )

    if not new_dir.exists():

        raise FileNotFoundError(
            "Nouveau modèle introuvable : "
            f"{new_dir}"
        )

    if args.beam_size < 1:

        raise ValueError(
            "--beam-size doit être "
            "supérieur ou égal à 1."
        )

    if args.length_penalty < 0:

        raise ValueError(
            "--length-penalty doit être "
            "supérieur ou égal à 0."
        )

    if (
        args.no_repeat_ngram_size
        < 0
    ):

        raise ValueError(
            "--no-repeat-ngram-size doit être "
            "supérieur ou égal à 0."
        )

    results = []

    print(
        "=" * 110
    )

    print(
        "KÉLOU — COMPARAISON "
        "WORD vs BPE GREEDY vs BPE BEAM"
    )

    print(
        "=" * 110
    )

    print(
        "Ancien modèle :",
        old_dir,
    )

    print(
        "Nouveau modèle:",
        new_dir,
    )

    print(
        "Beam size     :",
        args.beam_size,
    )

    print(
        "Length penalty:",
        args.length_penalty,
    )

    print(
        "No-repeat ngram:",
        args.no_repeat_ngram_size,
    )

    for (
        index,
        source,
    ) in enumerate(
        DEFAULT_SENTENCES,
        start=1,
    ):

        # =============================================================
        # Ancien WORD
        # =============================================================

        old_result = run_inference(
            str(
                old_dir
            ),
            source,
            decoding="greedy",
        )

        # =============================================================
        # Nouveau BPE greedy
        # =============================================================

        bpe_greedy_result = (
            run_inference(
                str(
                    new_dir
                ),
                source,
                decoding="greedy",
            )
        )

        # =============================================================
        # Nouveau BPE beam
        # =============================================================

        bpe_beam_result = (
            run_inference(
                str(
                    new_dir
                ),
                source,
                decoding="beam",

                beam_size=
                    args.beam_size,

                length_penalty=
                    args.length_penalty,

                no_repeat_ngram_size=
                    args.no_repeat_ngram_size,
            )
        )

        row = {
            "evaluation_id":
                index,

            "source":
                source,

            "old_word":
                old_result,

            "bpe_greedy":
                bpe_greedy_result,

            "bpe_beam":
                bpe_beam_result,
        }

        results.append(
            row
        )

        print()
        print(
            "-" * 110
        )

        print(
            f"[{index}] SOURCE"
        )

        print(
            source
        )

        print()

        print(
            "ANCIEN WORD / GREEDY"
        )

        print(
            result_text(
                old_result
            )
        )

        print(
            "Durée :",
            result_duration(
                old_result
            ),
        )

        print()

        print(
            "BPE / GREEDY"
        )

        print(
            result_text(
                bpe_greedy_result
            )
        )

        print(
            "Durée :",
            result_duration(
                bpe_greedy_result
            ),
        )

        if (
            bpe_greedy_result
            .get(
                "success"
            )
        ):

            pieces = (
                bpe_greedy_result
                .get(
                    "source_pieces",
                    [],
                )
            )

            if pieces:

                print(
                    "BPE source :",
                    " | ".join(
                        pieces
                    ),
                )

        print()

        print(
            "BPE / BEAM"
        )

        print(
            result_text(
                bpe_beam_result
            )
        )

        print(
            "Durée :",
            result_duration(
                bpe_beam_result
            ),
        )

        if (
            bpe_beam_result
            .get(
                "success"
            )
        ):

            print(
                "Tokens générés :",
                bpe_beam_result.get(
                    "generated_token_count",
                    "n/a",
                ),
            )

    # =========================================================================
    # Sauvegarde JSON
    # =========================================================================

    output = Path(
        args.output
    )

    output.parent.mkdir(
        parents=True,
        exist_ok=True,
    )

    payload = {
        "configuration": {
            "old_model_dir":
                str(
                    old_dir
                ),

            "new_model_dir":
                str(
                    new_dir
                ),

            "beam_size":
                args.beam_size,

            "length_penalty":
                args.length_penalty,

            "no_repeat_ngram_size":
                args.no_repeat_ngram_size,

            "sentence_count":
                len(
                    DEFAULT_SENTENCES
                ),
        },

        "results":
            results,
    }

    with output.open(
        "w",
        encoding="utf-8",
    ) as file:

        json.dump(
            payload,
            file,
            ensure_ascii=False,
            indent=2,
        )

    print()
    print(
        "=" * 110
    )

    print(
        "COMPARAISON TERMINÉE"
    )

    print(
        "Fichier généré :",
        output,
    )

    print(
        "=" * 110
    )


if __name__ == "__main__":
    main()