from __future__ import annotations

import argparse
import json
import sys
import time
from pathlib import Path
from typing import Any

import torch

from training.dataset import (
    SentencePieceVocabulary,
    TokenizerProtocol,
    Vocabulary,
    tokenizer_from_dict,
)
from training.model_transformer import (
    TransformerTranslationModel,
)


# ============================================================================
# Arguments CLI
# ============================================================================

def parse_args() -> argparse.Namespace:

    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — Moteur d'inférence pour la traduction "
            "arabe tchadien romanisé → français"
        )
    )

    parser.add_argument(
        "--model-dir",
        type=str,
        required=True,
        help=(
            "Répertoire contenant best_model.pt "
            "(ex: training/output/model_6)"
        ),
    )

    parser.add_argument(
        "--text",
        type=str,
        required=True,
        help="Phrase source à traduire.",
    )

    parser.add_argument(
        "--max-length",
        type=int,
        default=None,
        help=(
            "Longueur maximale de génération. "
            "Par défaut : valeur sauvegardée "
            "dans le checkpoint."
        ),
    )

    parser.add_argument(
        "--device",
        choices=[
            "auto",
            "cpu",
            "cuda",
        ],
        default="auto",
        help="Périphérique PyTorch.",
    )

    parser.add_argument(
        "--decoding",
        choices=[
            "greedy",
            "beam",
        ],
        default="greedy",
        help=(
            "Stratégie de décodage. "
            "Par défaut : greedy."
        ),
    )

    parser.add_argument(
        "--beam-size",
        type=int,
        default=5,
        help=(
            "Nombre d'hypothèses conservées "
            "pour le Beam Search."
        ),
    )

    parser.add_argument(
        "--length-penalty",
        type=float,
        default=0.8,
        help=(
            "Pénalité de longueur utilisée "
            "avec le Beam Search."
        ),
    )

    parser.add_argument(
        "--no-repeat-ngram-size",
        type=int,
        default=3,
        help=(
            "Taille du n-gram interdit en répétition. "
            "0 désactive cette contrainte."
        ),
    )

    parser.add_argument(
        "--json-only",
        action="store_true",
        help=(
            "Affiche uniquement la sortie JSON. "
            "Utile pour l'intégration Laravel."
        ),
    )

    return parser.parse_args()


# ============================================================================
# Device
# ============================================================================

def resolve_device(
    requested_device: str,
) -> torch.device:

    if requested_device == "cpu":

        return torch.device(
            "cpu"
        )

    if requested_device == "cuda":

        if not torch.cuda.is_available():

            raise RuntimeError(
                "CUDA a été demandé mais "
                "aucune GPU CUDA n'est disponible."
            )

        return torch.device(
            "cuda"
        )

    if torch.cuda.is_available():

        return torch.device(
            "cuda"
        )

    return torch.device(
        "cpu"
    )


# ============================================================================
# Checkpoint
# ============================================================================

def load_checkpoint(
    model_dir: Path,
    device: torch.device,
) -> dict[str, Any]:

    checkpoint_path = (
        model_dir
        / "best_model.pt"
    )

    if not checkpoint_path.is_file():

        raise FileNotFoundError(
            f"Checkpoint introuvable : "
            f"{checkpoint_path}"
        )

    checkpoint = torch.load(
        checkpoint_path,
        map_location=device,
    )

    if not isinstance(
        checkpoint,
        dict,
    ):

        raise RuntimeError(
            "Le checkpoint KÉLOU n'est pas "
            "un dictionnaire valide."
        )

    required_keys = [
        "architecture",
        "model_state_dict",
        "configuration",
        "source_vocabulary",
        "target_vocabulary",
    ]

    missing_keys = [
        key
        for key in required_keys
        if key not in checkpoint
    ]

    if missing_keys:

        raise RuntimeError(
            "Checkpoint KÉLOU incomplet. "
            "Clés manquantes : "
            + ", ".join(
                missing_keys
            )
        )

    return checkpoint


# ============================================================================
# Reconstruction des tokenizers
# ============================================================================

def load_tokenizers(
    checkpoint: dict[str, Any],
) -> tuple[
    TokenizerProtocol,
    TokenizerProtocol,
]:

    source_config = checkpoint[
        "source_vocabulary"
    ]

    target_config = checkpoint[
        "target_vocabulary"
    ]

    if not isinstance(
        source_config,
        dict,
    ):

        raise RuntimeError(
            "Configuration tokenizer source invalide."
        )

    if not isinstance(
        target_config,
        dict,
    ):

        raise RuntimeError(
            "Configuration tokenizer cible invalide."
        )

    source_tokenizer = (
        tokenizer_from_dict(
            source_config
        )
    )

    target_tokenizer = (
        tokenizer_from_dict(
            target_config
        )
    )

    return (
        source_tokenizer,
        target_tokenizer,
    )


# ============================================================================
# Construction du modèle
# ============================================================================

def build_inference_model(
    checkpoint: dict[str, Any],
    source_vocabulary: TokenizerProtocol,
    target_vocabulary: TokenizerProtocol,
    device: torch.device,
) -> TransformerTranslationModel:

    architecture = (
        checkpoint[
            "architecture"
        ]
    )

    if architecture != "transformer":

        raise RuntimeError(
            "Ce moteur d'inférence est actuellement "
            "prévu pour le Transformer. "
            f"Architecture reçue : "
            f"{architecture}"
        )

    configuration = (
        checkpoint[
            "configuration"
        ]
    )

    embedding_dim = int(
        configuration.get(
            "embedding_dim",
            256,
        )
    )

    hidden_dim = int(
        configuration.get(
            "hidden_dim",
            1024,
        )
    )

    num_layers = int(
        configuration.get(
            "num_layers",
            2,
        )
    )

    num_heads = int(
        configuration.get(
            "num_heads",
            8,
        )
    )

    dropout = float(
        configuration.get(
            "dropout",
            0.1,
        )
    )

    model = TransformerTranslationModel(
        source_vocab_size=len(
            source_vocabulary
        ),

        target_vocab_size=len(
            target_vocabulary
        ),

        d_model=embedding_dim,

        num_heads=num_heads,

        num_layers=num_layers,

        dropout=dropout,

        source_pad_index=(
            source_vocabulary.pad_index
        ),

        target_pad_index=(
            target_vocabulary.pad_index
        ),

        target_sos_index=(
            target_vocabulary.sos_index
        ),

        target_eos_index=(
            target_vocabulary.eos_index
        ),

        dim_feedforward=hidden_dim,
    )

    model.load_state_dict(
        checkpoint[
            "model_state_dict"
        ],
        strict=True,
    )

    model = model.to(
        device
    )

    model.eval()

    return model


# ============================================================================
# Traduction
# ============================================================================

@torch.inference_mode()
def translate_text(
    model: TransformerTranslationModel,
    text: str,
    source_vocabulary: TokenizerProtocol,
    target_vocabulary: TokenizerProtocol,
    device: torch.device,
    max_length: int,
    decoding: str = "greedy",
    beam_size: int = 5,
    length_penalty: float = 0.8,
    no_repeat_ngram_size: int = 3,
) -> tuple[
    str,
    list[int],
]:

    clean_text = (
        text.strip()
    )

    if not clean_text:

        raise ValueError(
            "Le texte source est vide."
        )

    source_indices = (
        source_vocabulary.encode(
            clean_text,
            add_special_tokens=True,
        )
    )

    source_tensor = torch.tensor(
        [
            source_indices
        ],
        dtype=torch.long,
        device=device,
    )

    if decoding == "greedy":

        generated = model.translate(
            source_tensor,
            max_length=max_length,
        )

    elif decoding == "beam":

        generated = model.translate_beam(
            source_tensor,
            max_length=max_length,
            beam_size=beam_size,
            length_penalty=length_penalty,
            no_repeat_ngram_size=
                no_repeat_ngram_size,
        )

    else:

        raise ValueError(
            f"Décodage inconnu : {decoding}"
        )

    generated_indices = (
        generated[0]
        .detach()
        .cpu()
        .tolist()
    )

    translation = (
        target_vocabulary.decode(
            generated_indices,
            remove_special_tokens=True,
        )
    )

    return (
        translation,
        generated_indices,
    )


# ============================================================================
# OOV
# ============================================================================

def detect_unknown_tokens_word(
    text: str,
    vocabulary: Vocabulary,
) -> list[str]:

    encoded = (
        vocabulary.encode(
            text,
            add_special_tokens=False,
        )
    )

    tokens = (
        text.strip()
        .split()
    )

    unknown = []

    for (
        token,
        index,
    ) in zip(
        tokens,
        encoded,
    ):

        if (
            int(index)
            == vocabulary.unk_index
        ):

            unknown.append(
                token
            )

    return unknown


def detect_unknown_tokens_sentencepiece(
    text: str,
    vocabulary: SentencePieceVocabulary,
) -> list[str]:

    normalized = (
        vocabulary.normalize(
            text
        )
    )

    if not normalized:

        return []

    pieces = (
        vocabulary.processor.encode(
            normalized,
            out_type=str,
        )
    )

    ids = (
        vocabulary.processor.encode(
            normalized,
            out_type=int,
        )
    )

    unknown = []

    for (
        piece,
        index,
    ) in zip(
        pieces,
        ids,
    ):

        if (
            int(index)
            == vocabulary.unk_index
        ):

            unknown.append(
                piece
            )

    return unknown


def detect_unknown_tokens(
    text: str,
    vocabulary: TokenizerProtocol,
) -> list[str]:

    tokenizer_type = getattr(
        vocabulary,
        "tokenizer_type",
        "word",
    )

    if tokenizer_type == "word":

        if not isinstance(
            vocabulary,
            Vocabulary,
        ):

            return []

        return (
            detect_unknown_tokens_word(
                text,
                vocabulary,
            )
        )

    if (
        tokenizer_type
        == "sentencepiece"
    ):

        if not isinstance(
            vocabulary,
            SentencePieceVocabulary,
        ):

            return []

        return (
            detect_unknown_tokens_sentencepiece(
                text,
                vocabulary,
            )
        )

    return []


# ============================================================================
# Infos tokenizer
# ============================================================================

def tokenizer_name(
    tokenizer: TokenizerProtocol,
) -> str:

    return str(
        getattr(
            tokenizer,
            "tokenizer_type",
            "word",
        )
    )


def get_source_pieces(
    text: str,
    tokenizer: TokenizerProtocol,
) -> list[str] | None:

    if isinstance(
        tokenizer,
        SentencePieceVocabulary,
    ):

        return (
            tokenizer.pieces(
                text
            )
        )

    return None


# ============================================================================
# Résultat JSON
# ============================================================================

def build_result(
    *,
    text: str,
    translation: str,
    architecture: str,
    tokenizer: str,
    device: torch.device,
    duration_seconds: float,
    max_length: int,
    epoch: Any,
    validation_loss: Any,
    source_vocab_size: int,
    target_vocab_size: int,
    unknown_tokens: list[str],
    source_pieces: list[str] | None,
    model_path: str,
    decoding: str,
    beam_size: int | None,
    length_penalty: float | None,
    no_repeat_ngram_size: int | None,
) -> dict[str, Any]:

    result = {
        "success":
            True,

        "source":
            text,

        "translation":
            translation,

        "architecture":
            architecture,

        "tokenizer":
            tokenizer,

        "decoding":
            decoding,

        "beam_size":
            beam_size,

        "length_penalty":
            length_penalty,

        "no_repeat_ngram_size":
            no_repeat_ngram_size,

        "device":
            str(
                device
            ),

        "inference_duration_seconds":
            round(
                duration_seconds,
                6,
            ),

        "max_translation_length":
            max_length,

        "checkpoint_epoch":
            epoch,

        "checkpoint_validation_loss":
            validation_loss,

        "source_vocab_size":
            source_vocab_size,

        "target_vocab_size":
            target_vocab_size,

        "unknown_tokens":
            unknown_tokens,

        "unknown_token_count":
            len(
                unknown_tokens
            ),

        "model_path":
            model_path,
    }

    if source_pieces is not None:

        result[
            "source_pieces"
        ] = source_pieces

    return result


# ============================================================================
# Main
# ============================================================================

def main() -> None:

    args = parse_args()

    try:

        model_dir = Path(
            args.model_dir
        ).expanduser().resolve()

        device = resolve_device(
            args.device
        )

        checkpoint = load_checkpoint(
            model_dir=model_dir,
            device=device,
        )

        configuration = (
            checkpoint[
                "configuration"
            ]
        )

        architecture = (
            checkpoint[
                "architecture"
            ]
        )

        (
            source_vocabulary,
            target_vocabulary,
        ) = load_tokenizers(
            checkpoint
        )

        tokenizer_type = (
            tokenizer_name(
                source_vocabulary
            )
        )

        model = build_inference_model(
            checkpoint=checkpoint,

            source_vocabulary=
                source_vocabulary,

            target_vocabulary=
                target_vocabulary,

            device=device,
        )

        max_length = (
            args.max_length

            if (
                args.max_length
                is not None
            )

            else int(
                configuration.get(
                    "max_translation_length",
                    80,
                )
            )
        )

        if max_length < 1:

            raise ValueError(
                "--max-length doit être "
                "supérieur à zéro."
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

        if args.no_repeat_ngram_size < 0:

            raise ValueError(
                "--no-repeat-ngram-size doit être "
                "supérieur ou égal à 0."
            )

        unknown_tokens = (
            detect_unknown_tokens(
                args.text,
                source_vocabulary,
            )
        )

        source_pieces = (
            get_source_pieces(
                args.text,
                source_vocabulary,
            )
        )

        started_at = (
            time.perf_counter()
        )

        (
            translation,
            generated_indices,
        ) = translate_text(
            model=model,

            text=args.text,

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

        duration_seconds = (
            time.perf_counter()
            - started_at
        )

        result = build_result(
            text=
                args.text.strip(),

            translation=
                translation,

            architecture=
                architecture,

            tokenizer=
                tokenizer_type,

            device=
                device,

            duration_seconds=
                duration_seconds,

            max_length=
                max_length,

            epoch=
                checkpoint.get(
                    "epoch"
                ),

            validation_loss=
                checkpoint.get(
                    "validation_loss"
                ),

            source_vocab_size=
                len(
                    source_vocabulary
                ),

            target_vocab_size=
                len(
                    target_vocabulary
                ),

            unknown_tokens=
                unknown_tokens,

            source_pieces=
                source_pieces,

            model_path=
                str(
                    model_dir
                    / "best_model.pt"
                ),

            decoding=
                args.decoding,

            beam_size=
                (
                    args.beam_size
                    if args.decoding == "beam"
                    else None
                ),

            length_penalty=
                (
                    args.length_penalty
                    if args.decoding == "beam"
                    else None
                ),

            no_repeat_ngram_size=
                (
                    args.no_repeat_ngram_size
                    if args.decoding == "beam"
                    else None
                ),
        )

        result[
            "generated_token_count"
        ] = len(
            generated_indices
        )

        # =================================================================
        # Mode Laravel / machine
        # =================================================================

        if args.json_only:

            print(
                json.dumps(
                    result,
                    ensure_ascii=False,
                )
            )

            return

        # =================================================================
        # Mode humain
        # =================================================================

        print(
            "=" * 72
        )

        print(
            "KÉLOU — Inférence de traduction"
        )

        print(
            "=" * 72
        )

        print(
            "Architecture :",
            architecture,
        )

        print(
            "Tokenizer    :",
            tokenizer_type,
        )

        print(
            "Décodage     :",
            args.decoding,
        )

        if args.decoding == "beam":

            print(
                "Beam size    :",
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

        print(
            "Device       :",
            device,
        )

        print(
            "Epoch        :",
            checkpoint.get(
                "epoch"
            ),
        )

        print(
            "Val Loss     :",
            checkpoint.get(
                "validation_loss"
            ),
        )

        print(
            "Source vocab :",
            len(
                source_vocabulary
            ),
        )

        print(
            "Target vocab :",
            len(
                target_vocabulary
            ),
        )

        if source_pieces is not None:

            print(
                "Source BPE   :",
                " | ".join(
                    source_pieces
                ),
            )

        print(
            "-" * 72
        )

        print(
            "SOURCE       :",
            args.text.strip(),
        )

        print(
            "TRADUCTION   :",
            translation,
        )

        print(
            "DURÉE        :",
            f"{duration_seconds:.4f} s",
        )

        if unknown_tokens:

            print(
                "TOKENS OOV   :",
                ", ".join(
                    unknown_tokens
                ),
            )

        else:

            print(
                "TOKENS OOV   : aucun"
            )

        print(
            "=" * 72
        )

        print(
            "TALAT_INFERENCE_JSON="
            + json.dumps(
                result,
                ensure_ascii=False,
            )
        )

    except Exception as exception:

        error_result = {
            "success":
                False,

            "error":
                str(
                    exception
                ),

            "error_type":
                exception
                .__class__
                .__name__,
        }

        if args.json_only:

            print(
                json.dumps(
                    error_result,
                    ensure_ascii=False,
                )
            )

        else:

            print(
                "ERREUR KÉLOU :",
                str(
                    exception
                ),
                file=sys.stderr,
            )

            print(
                "TALAT_INFERENCE_JSON="
                + json.dumps(
                    error_result,
                    ensure_ascii=False,
                )
            )

        sys.exit(
            1
        )


if __name__ == "__main__":
    main()