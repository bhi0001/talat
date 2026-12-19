import argparse
import json
import math
import time
from pathlib import Path

import torch
import torch.nn as nn

from torch.nn.utils import clip_grad_norm_
from torch.utils.data import DataLoader

from training.dataset import (
    SentencePieceVocabulary,
    TranslationCollator,
    TranslationDataset,
    Vocabulary,
    load_split_from_database,
)

from training.evaluate import (
    compute_translation_metrics,
)

from training.model_seq2seq import (
    Decoder,
    Encoder,
    Seq2Seq,
)

from training.model_seq2seq_attention import (
    Decoder as AttentionDecoder,
    Encoder as AttentionEncoder,
    Seq2SeqAttention,
)

from training.model_transformer import (
    TransformerTranslationModel,
)

from training.utils import (
    save_json,
    set_seed,
)


# ============================================================
# Répertoire racine du projet
# ============================================================

PROJECT_ROOT = (
    Path(__file__)
    .resolve()
    .parent
    .parent
)


# ============================================================
# Arguments CLI
# ============================================================

def parse_arguments():

    parser = argparse.ArgumentParser(
        description=(
            "Moteur d'entraînement KÉLOU "
            "pour la traduction automatique "
            "arabe tchadien romanisé → français"
        )
    )


    # --------------------------------------------------------
    # Architecture
    # --------------------------------------------------------

    parser.add_argument(
        "--architecture",
        type=str,
        choices=[
            "seq2seq_lstm",
            "seq2seq_attention",
            "transformer",
        ],
        default="seq2seq_lstm",
    )


    # --------------------------------------------------------
    # Dataset
    # --------------------------------------------------------

    parser.add_argument(
        "--dataset-version-id",
        type=int,
        required=True,
    )


    # --------------------------------------------------------
    # Entraînement
    # --------------------------------------------------------

    parser.add_argument(
        "--epochs",
        type=int,
        default=20,
    )

    parser.add_argument(
        "--batch-size",
        type=int,
        default=32,
    )

    parser.add_argument(
        "--learning-rate",
        type=float,
        default=0.0001,
    )


    # --------------------------------------------------------
    # Dimensions
    # --------------------------------------------------------

    parser.add_argument(
        "--embedding-dim",
        type=int,
        default=256,
    )

    parser.add_argument(
        "--hidden-dim",
        type=int,
        default=512,
    )

    parser.add_argument(
        "--num-layers",
        type=int,
        default=2,
    )


    # --------------------------------------------------------
    # Transformer / Multi-Head Attention
    # --------------------------------------------------------

    parser.add_argument(
        "--num-heads",
        type=int,
        default=8,
    )


    # --------------------------------------------------------
    # Régularisation
    # --------------------------------------------------------

    parser.add_argument(
        "--dropout",
        type=float,
        default=0.10,
    )


    # --------------------------------------------------------
    # Reproductibilité
    # --------------------------------------------------------

    parser.add_argument(
        "--seed",
        type=int,
        default=2026,
    )


    # --------------------------------------------------------
    # Vocabulaire
    # --------------------------------------------------------

    parser.add_argument(
        "--min-frequency",
        type=int,
        default=1,
    )


    # --------------------------------------------------------
    # Seq2Seq
    # --------------------------------------------------------

    parser.add_argument(
        "--teacher-forcing",
        type=float,
        default=0.5,
    )


    # --------------------------------------------------------
    # Décodage
    # --------------------------------------------------------

    parser.add_argument(
        "--max-translation-length",
        type=int,
        default=80,
    )


    # --------------------------------------------------------
    # Tokenizer
    # --------------------------------------------------------

    parser.add_argument(
        "--tokenizer",
        type=str,
        choices=[
            "word",
            "sentencepiece",
        ],
        default="word",
        help=(
            "Type de tokenizer : 'word' pour le vocabulaire "
            "historique ou 'sentencepiece' pour BPE."
        ),
    )

    parser.add_argument(
        "--source-tokenizer-model",
        type=str,
        default=None,
        help=(
            "Chemin vers le modèle SentencePiece source. "
            "Requis avec --tokenizer sentencepiece."
        ),
    )

    parser.add_argument(
        "--target-tokenizer-model",
        type=str,
        default=None,
        help=(
            "Chemin vers le modèle SentencePiece cible. "
            "Requis avec --tokenizer sentencepiece."
        ),
    )


    # --------------------------------------------------------
    # Sortie
    # --------------------------------------------------------

    parser.add_argument(
        "--output-dir",
        type=str,
        default=str(
            PROJECT_ROOT
            / "training"
            / "output"
            / "default"
        ),
    )

    return parser.parse_args()


# ============================================================
# Construction des vocabulaires
# ============================================================

def build_vocabularies(
    train_entries,
    min_frequency,
    tokenizer_type="word",
    source_tokenizer_model=None,
    target_tokenizer_model=None,
):
    """
    Construit ou charge les tokenizers KÉLOU.

    - word : vocabulaire historique construit sur Train uniquement.
    - sentencepiece : charge les modèles BPE déjà entraînés sur Train.
    """

    if tokenizer_type == "word":

        source_vocab = Vocabulary(
            min_frequency=min_frequency,
        )

        target_vocab = Vocabulary(
            min_frequency=min_frequency,
        )

        source_vocab.build(
            [
                item["source"]
                for item
                in train_entries
            ]
        )

        target_vocab.build(
            [
                item["target"]
                for item
                in train_entries
            ]
        )

        return (
            source_vocab,
            target_vocab,
        )

    if tokenizer_type == "sentencepiece":

        if not source_tokenizer_model:
            raise ValueError(
                "--source-tokenizer-model est requis "
                "avec --tokenizer sentencepiece."
            )

        if not target_tokenizer_model:
            raise ValueError(
                "--target-tokenizer-model est requis "
                "avec --tokenizer sentencepiece."
            )

        source_model_path = Path(
            source_tokenizer_model
        ).expanduser()

        target_model_path = Path(
            target_tokenizer_model
        ).expanduser()

        if not source_model_path.is_absolute():
            source_model_path = (
                PROJECT_ROOT
                / source_model_path
            ).resolve()

        if not target_model_path.is_absolute():
            target_model_path = (
                PROJECT_ROOT
                / target_model_path
            ).resolve()

        if not source_model_path.exists():
            raise FileNotFoundError(
                "Modèle SentencePiece source introuvable : "
                f"{source_model_path}"
            )

        if not target_model_path.exists():
            raise FileNotFoundError(
                "Modèle SentencePiece cible introuvable : "
                f"{target_model_path}"
            )

        source_vocab = SentencePieceVocabulary(
            source_model_path,
            lowercase=True,
            side="source",
        )

        target_vocab = SentencePieceVocabulary(
            target_model_path,
            lowercase=False,
            side="target",
        )

        return (
            source_vocab,
            target_vocab,
        )

    raise ValueError(
        "Tokenizer KÉLOU non supporté : "
        f"{tokenizer_type}"
    )


# ============================================================
# Construction des DataLoaders
# ============================================================

def build_dataloaders(
    train_entries,
    validation_entries,
    test_entries,
    source_vocab,
    target_vocab,
    batch_size,
):

    train_dataset = TranslationDataset(
        train_entries,
        source_vocab,
        target_vocab,
    )


    validation_dataset = TranslationDataset(
        validation_entries,
        source_vocab,
        target_vocab,
    )


    test_dataset = TranslationDataset(
        test_entries,
        source_vocab,
        target_vocab,
    )


    collator = TranslationCollator(
        source_pad_index=
            source_vocab.pad_index,

        target_pad_index=
            target_vocab.pad_index,
    )


    train_loader = DataLoader(
        train_dataset,
        batch_size=batch_size,
        shuffle=True,
        collate_fn=collator,
    )


    validation_loader = DataLoader(
        validation_dataset,
        batch_size=batch_size,
        shuffle=False,
        collate_fn=collator,
    )


    test_loader = DataLoader(
        test_dataset,
        batch_size=batch_size,
        shuffle=False,
        collate_fn=collator,
    )


    return (
        train_loader,
        validation_loader,
        test_loader,
    )


# ============================================================
# Construction dynamique du modèle
# ============================================================

def build_model(
    source_vocab,
    target_vocab,
    args,
    device,
):

    """
    Construit l'architecture sélectionnée.

    Architectures supportées :

    - seq2seq_lstm
    - seq2seq_attention
    - transformer
    """


    # ========================================================
    # 1. Seq2Seq LSTM classique
    # ========================================================

    if args.architecture == "seq2seq_lstm":

        encoder = Encoder(
            input_size=
                len(source_vocab),

            embedding_dim=
                args.embedding_dim,

            hidden_dim=
                args.hidden_dim,

            num_layers=
                args.num_layers,

            dropout=
                args.dropout,

            pad_index=
                source_vocab.pad_index,
        )


        decoder = Decoder(
            output_size=
                len(target_vocab),

            embedding_dim=
                args.embedding_dim,

            hidden_dim=
                args.hidden_dim,

            num_layers=
                args.num_layers,

            dropout=
                args.dropout,

            pad_index=
                target_vocab.pad_index,
        )


        model = Seq2Seq(
            encoder=encoder,
            decoder=decoder,

            target_sos_index=
                target_vocab.sos_index,

            target_eos_index=
                target_vocab.eos_index,
        )


    # ========================================================
    # 2. Seq2Seq LSTM + Attention de Bahdanau
    # ========================================================

    elif (
        args.architecture
        == "seq2seq_attention"
    ):

        encoder = AttentionEncoder(
            input_size=
                len(source_vocab),

            embedding_dim=
                args.embedding_dim,

            hidden_dim=
                args.hidden_dim,

            num_layers=
                args.num_layers,

            dropout=
                args.dropout,

            pad_index=
                source_vocab.pad_index,
        )


        decoder = AttentionDecoder(
            output_size=
                len(target_vocab),

            embedding_dim=
                args.embedding_dim,

            hidden_dim=
                args.hidden_dim,

            num_layers=
                args.num_layers,

            dropout=
                args.dropout,

            pad_index=
                target_vocab.pad_index,
        )


        model = Seq2SeqAttention(
            encoder=encoder,
            decoder=decoder,

            source_pad_index=
                source_vocab.pad_index,

            target_sos_index=
                target_vocab.sos_index,

            target_eos_index=
                target_vocab.eos_index,
        )


    # ========================================================
    # 3. Transformer
    # ========================================================

    elif args.architecture == "transformer":

        # ----------------------------------------------------
        # Vérification Multi-Head Attention
        # ----------------------------------------------------

        if args.num_heads < 1:
            raise ValueError(
                "num_heads doit être supérieur ou égal à 1."
            )


        if (
            args.embedding_dim
            % args.num_heads
            != 0
        ):
            raise ValueError(
                "Pour le Transformer, embedding_dim "
                "doit être divisible par num_heads. "
                f"Valeurs reçues : "
                f"embedding_dim={args.embedding_dim}, "
                f"num_heads={args.num_heads}."
            )


        model = TransformerTranslationModel(
            source_vocab_size=
                len(source_vocab),

            target_vocab_size=
                len(target_vocab),

            d_model=
                args.embedding_dim,

            num_heads=
                args.num_heads,

            num_layers=
                args.num_layers,

            dropout=
                args.dropout,

            source_pad_index=
                source_vocab.pad_index,

            target_pad_index=
                target_vocab.pad_index,

            target_sos_index=
                target_vocab.sos_index,

            target_eos_index=
                target_vocab.eos_index,

            dim_feedforward=
                args.hidden_dim,
        )


    # ========================================================
    # Architecture non reconnue
    # ========================================================

    else:

        raise ValueError(
            "Architecture KÉLOU non supportée : "
            f"{args.architecture}"
        )


    return model.to(
        device
    )


# ============================================================
# Calcul de la Loss
# ============================================================

def compute_loss(
    outputs,
    targets,
    criterion,
):

    """
    Calcul de la Cross-Entropy Loss.

    outputs :
        [batch, sequence, vocab]

    targets :
        [batch, sequence]

    Le token <sos> est ignoré.
    """


    output_size = (
        outputs.size(-1)
    )


    outputs = (
        outputs[:, 1:]
        .reshape(
            -1,
            output_size,
        )
    )


    targets = (
        targets[:, 1:]
        .reshape(-1)
    )


    return criterion(
        outputs,
        targets,
    )


# ============================================================
# Une epoch d'entraînement
# ============================================================

def train_epoch(
    model,
    loader,
    optimizer,
    criterion,
    device,
    teacher_forcing,
):

    model.train()

    total_loss = 0.0


    for batch in loader:

        source = (
            batch["source"]
            .to(device)
        )


        target = (
            batch["target"]
            .to(device)
        )


        optimizer.zero_grad()


        outputs = model(
            source,
            target,
            teacher_forcing_ratio=
                teacher_forcing,
        )


        loss = compute_loss(
            outputs,
            target,
            criterion,
        )


        loss.backward()


        # ----------------------------------------------------
        # Gradient clipping
        # ----------------------------------------------------

        clip_grad_norm_(
            model.parameters(),
            max_norm=1.0,
        )


        optimizer.step()


        total_loss += float(
            loss.item()
        )


    if len(loader) == 0:
        return 0.0


    return (
        total_loss
        / len(loader)
    )


# ============================================================
# Validation
# ============================================================

@torch.no_grad()
def evaluate_loss(
    model,
    loader,
    criterion,
    device,
):

    model.eval()

    total_loss = 0.0


    for batch in loader:

        source = (
            batch["source"]
            .to(device)
        )


        target = (
            batch["target"]
            .to(device)
        )


        outputs = model(
            source,
            target,
            teacher_forcing_ratio=0.0,
        )


        loss = compute_loss(
            outputs,
            target,
            criterion,
        )


        total_loss += float(
            loss.item()
        )


    if len(loader) == 0:
        return 0.0


    return (
        total_loss
        / len(loader)
    )


# ============================================================
# Traduction du jeu de test
# ============================================================

@torch.no_grad()
def translate_test_set(
    model,
    loader,
    target_vocab,
    device,
    max_length,
):

    model.eval()


    hypotheses = []
    references = []
    examples = []


    for batch in loader:

        source = (
            batch["source"]
            .to(device)
        )


        generated = model.translate(
            source,
            max_length=max_length,
        )


        generated = (
            generated.cpu()
        )


        for index in range(
            generated.size(0)
        ):

            prediction = (
                target_vocab.decode(
                    generated[
                        index
                    ].tolist()
                )
            )


            reference = (
                batch[
                    "target_texts"
                ][index]
            )


            source_text = (
                batch[
                    "source_texts"
                ][index]
            )


            hypotheses.append(
                prediction
            )


            references.append(
                reference
            )


            # ------------------------------------------------
            # Exemples qualitatifs
            # ------------------------------------------------

            if len(examples) < 20:

                examples.append({
                    "source":
                        source_text,

                    "reference":
                        reference,

                    "prediction":
                        prediction,
                })


    return (
        hypotheses,
        references,
        examples,
    )


# ============================================================
# Sauvegarde checkpoint
# ============================================================

def save_checkpoint(
    path,
    model,
    optimizer,
    epoch,
    validation_loss,
    args,
    source_vocab,
    target_vocab,
):

    torch.save(
        {
            "epoch":
                epoch,

            "architecture":
                args.architecture,

            "model_state_dict":
                model.state_dict(),

            "optimizer_state_dict":
                optimizer.state_dict(),

            "validation_loss":
                validation_loss,

            "configuration":
                vars(args),

            "tokenizer":
                args.tokenizer,

            "source_tokenizer_model":
                args.source_tokenizer_model,

            "target_tokenizer_model":
                args.target_tokenizer_model,

            "source_vocabulary":
                source_vocab.to_dict(),

            "target_vocabulary":
                target_vocab.to_dict(),
        },
        path,
    )


# ============================================================
# Programme principal
# ============================================================

def main():

    # --------------------------------------------------------
    # Arguments
    # --------------------------------------------------------

    args = parse_arguments()


    # --------------------------------------------------------
    # Reproductibilité
    # --------------------------------------------------------

    set_seed(
        args.seed
    )


    # --------------------------------------------------------
    # Device
    # --------------------------------------------------------

    device = torch.device(
        "cuda"
        if torch.cuda.is_available()
        else "cpu"
    )


    # --------------------------------------------------------
    # Répertoire sortie
    # --------------------------------------------------------

    output_dir = Path(
        args.output_dir
    )


    output_dir.mkdir(
        parents=True,
        exist_ok=True,
    )


    # ========================================================
    # Informations générales
    # ========================================================

    print("=" * 72)

    print(
        "KÉLOU — Entraînement "
        "de traduction automatique"
    )

    print("=" * 72)


    print(
        "Architecture :",
        args.architecture,
    )


    print(
        "Device :",
        device,
    )


    print(
        "Dataset version :",
        args.dataset_version_id,
    )


    print(
        "Seed :",
        args.seed,
    )


    print(
        "Epochs :",
        args.epochs,
    )


    print(
        "Batch size :",
        args.batch_size,
    )


    print(
        "Learning rate :",
        args.learning_rate,
    )


    print(
        "Embedding dim :",
        args.embedding_dim,
    )


    print(
        "Hidden / FeedForward dim :",
        args.hidden_dim,
    )


    print(
        "Couches :",
        args.num_layers,
    )


    if args.architecture == "transformer":

        print(
            "Têtes attention :",
            args.num_heads,
        )


    print(
        "Dropout :",
        args.dropout,
    )


    # ========================================================
    # Chargement du dataset
    # ========================================================

    train_entries = (
        load_split_from_database(
            dataset_version_id=
                args.dataset_version_id,

            split="train",
        )
    )


    validation_entries = (
        load_split_from_database(
            dataset_version_id=
                args.dataset_version_id,

            split="validation",
        )
    )


    test_entries = (
        load_split_from_database(
            dataset_version_id=
                args.dataset_version_id,

            split="test",
        )
    )


    print(
        "Train :",
        len(train_entries),
    )


    print(
        "Validation :",
        len(validation_entries),
    )


    print(
        "Test :",
        len(test_entries),
    )


    if not train_entries:
        raise RuntimeError(
            "Le jeu Train est vide."
        )


    if not validation_entries:
        raise RuntimeError(
            "Le jeu Validation est vide."
        )


    if not test_entries:
        raise RuntimeError(
            "Le jeu Test est vide."
        )


    # ========================================================
    # Construction vocabulaires
    # ========================================================

    (
        source_vocab,
        target_vocab,
    ) = build_vocabularies(
        train_entries=train_entries,
        min_frequency=args.min_frequency,
        tokenizer_type=args.tokenizer,
        source_tokenizer_model=
            args.source_tokenizer_model,
        target_tokenizer_model=
            args.target_tokenizer_model,
    )


    print(
        "Tokenizer :",
        args.tokenizer,
    )


    if args.tokenizer == "sentencepiece":

        print(
            "SentencePiece source :",
            source_vocab.model_path,
        )

        print(
            "SentencePiece cible :",
            target_vocab.model_path,
        )


    print(
        "Vocabulaire source :",
        len(source_vocab),
    )


    print(
        "Vocabulaire cible :",
        len(target_vocab),
    )


    # ========================================================
    # DataLoaders
    # ========================================================

    (
        train_loader,
        validation_loader,
        test_loader,
    ) = build_dataloaders(
        train_entries,
        validation_entries,
        test_entries,
        source_vocab,
        target_vocab,
        args.batch_size,
    )


    # ========================================================
    # Construction du modèle
    # ========================================================

    model = build_model(
        source_vocab,
        target_vocab,
        args,
        device,
    )


    # --------------------------------------------------------
    # Paramètres
    # --------------------------------------------------------

    total_parameters = sum(
        parameter.numel()
        for parameter
        in model.parameters()
    )


    trainable_parameters = sum(
        parameter.numel()
        for parameter
        in model.parameters()
        if parameter.requires_grad
    )


    print(
        "Paramètres totaux :",
        total_parameters,
    )


    print(
        "Paramètres entraînables :",
        trainable_parameters,
    )


    # ========================================================
    # Loss
    # ========================================================

    criterion = (
        nn.CrossEntropyLoss(
            ignore_index=
                target_vocab.pad_index
        )
    )


    # ========================================================
    # Optimiseur
    # ========================================================

    optimizer = torch.optim.Adam(
        model.parameters(),
        lr=args.learning_rate,
    )


    # ========================================================
    # Suivi du meilleur modèle
    # ========================================================

    best_validation_loss = (
        math.inf
    )


    best_model_path = (
        output_dir
        / "best_model.pt"
    )


    history = []


    start_time = (
        time.time()
    )


    # ========================================================
    # Boucle d'entraînement
    # ========================================================

    for epoch in range(
        1,
        args.epochs + 1,
    ):

        epoch_start = (
            time.time()
        )


        # ----------------------------------------------------
        # Train
        # ----------------------------------------------------

        training_loss = train_epoch(
            model=model,

            loader=
                train_loader,

            optimizer=
                optimizer,

            criterion=
                criterion,

            device=
                device,

            teacher_forcing=
                args.teacher_forcing,
        )


        # ----------------------------------------------------
        # Validation
        # ----------------------------------------------------

        validation_loss = evaluate_loss(
            model=model,

            loader=
                validation_loader,

            criterion=
                criterion,

            device=
                device,
        )


        duration = (
            time.time()
            - epoch_start
        )


        history.append({
            "epoch":
                epoch,

            "training_loss":
                training_loss,

            "validation_loss":
                validation_loss,

            "duration_seconds":
                duration,
        })


        print(
            f"Epoch "
            f"{epoch:02d}/"
            f"{args.epochs:02d}"
            f" | train="
            f"{training_loss:.4f}"
            f" | val="
            f"{validation_loss:.4f}"
            f" | "
            f"{duration:.1f}s"
        )


        # ----------------------------------------------------
        # Meilleur checkpoint
        # ----------------------------------------------------

        if (
            validation_loss
            < best_validation_loss
        ):

            best_validation_loss = (
                validation_loss
            )


            save_checkpoint(
                path=
                    best_model_path,

                model=
                    model,

                optimizer=
                    optimizer,

                epoch=
                    epoch,

                validation_loss=
                    validation_loss,

                args=
                    args,

                source_vocab=
                    source_vocab,

                target_vocab=
                    target_vocab,
            )


            print(
                "  ↳ meilleur modèle "
                "sauvegardé"
            )


    # ========================================================
    # Fin de l'entraînement
    # ========================================================

    total_duration = (
        time.time()
        - start_time
    )


    # ========================================================
    # Chargement du meilleur checkpoint
    # ========================================================

    if not best_model_path.exists():

        raise RuntimeError(
            "Aucun checkpoint "
            "n'a été sauvegardé."
        )


    checkpoint = torch.load(
        best_model_path,
        map_location=device,
        weights_only=False,
    )


    model.load_state_dict(
        checkpoint[
            "model_state_dict"
        ]
    )


    # ========================================================
    # Traduction du jeu Test
    # ========================================================

    (
        hypotheses,
        references,
        examples,
    ) = translate_test_set(
        model=
            model,

        loader=
            test_loader,

        target_vocab=
            target_vocab,

        device=
            device,

        max_length=
            args.max_translation_length,
    )


    # ========================================================
    # Métriques
    # ========================================================

    metrics = (
        compute_translation_metrics(
            hypotheses,
            references,
        )
    )


    metrics[
        "architecture"
    ] = (
        args.architecture
    )


    metrics[
        "tokenizer"
    ] = (
        args.tokenizer
    )


    if args.tokenizer == "sentencepiece":

        metrics[
            "source_tokenizer_model"
        ] = str(
            source_vocab.model_path
        )

        metrics[
            "target_tokenizer_model"
        ] = str(
            target_vocab.model_path
        )


    metrics[
        "training_loss"
    ] = (
        history[-1][
            "training_loss"
        ]
        if history
        else None
    )


    metrics[
        "validation_loss"
    ] = (
        best_validation_loss
    )


    metrics[
        "training_duration_seconds"
    ] = int(
        total_duration
    )


    metrics[
        "best_epoch"
    ] = int(
        checkpoint[
            "epoch"
        ]
    )


    metrics[
        "train_count"
    ] = len(
        train_entries
    )


    metrics[
        "validation_count"
    ] = len(
        validation_entries
    )


    metrics[
        "test_count"
    ] = len(
        test_entries
    )


    metrics[
        "source_vocab_size"
    ] = len(
        source_vocab
    )


    metrics[
        "target_vocab_size"
    ] = len(
        target_vocab
    )


    metrics[
        "device"
    ] = str(
        device
    )


    metrics[
        "total_parameters"
    ] = int(
        total_parameters
    )


    metrics[
        "trainable_parameters"
    ] = int(
        trainable_parameters
    )


    metrics[
        "embedding_dim"
    ] = int(
        args.embedding_dim
    )


    metrics[
        "hidden_dim"
    ] = int(
        args.hidden_dim
    )


    metrics[
        "num_layers"
    ] = int(
        args.num_layers
    )


    metrics[
        "dropout"
    ] = float(
        args.dropout
    )


    if (
        args.architecture
        == "transformer"
    ):

        metrics[
            "num_heads"
        ] = int(
            args.num_heads
        )


    metrics[
        "model_path"
    ] = str(
        best_model_path
    )


    # ========================================================
    # Sauvegarde des résultats
    # ========================================================

    save_json(
        output_dir
        / "metrics.json",
        metrics,
    )


    save_json(
        output_dir
        / "history.json",
        history,
    )


    save_json(
        output_dir
        / "examples.json",
        examples,
    )


    save_json(
        output_dir
        / "source_vocab.json",
        source_vocab.to_dict(),
    )


    save_json(
        output_dir
        / "target_vocab.json",
        target_vocab.to_dict(),
    )


    # ========================================================
    # Affichage final
    # ========================================================

    print()

    print("=" * 72)

    print(
        "Évaluation finale KÉLOU"
    )

    print("=" * 72)


    print(
        "Architecture :",
        args.architecture,
    )


    print(
        "Tokenizer :",
        args.tokenizer,
    )


    print(
        f"BLEU : "
        f"{metrics['bleu']:.4f}"
    )


    print(
        f"chrF : "
        f"{metrics['chrf']:.4f}"
    )


    print(
        f"TER  : "
        f"{metrics['ter']:.4f}"
    )


    print(
        f"Training Loss : "
        f"{metrics['training_loss']:.4f}"
    )


    print(
        f"Validation Loss : "
        f"{metrics['validation_loss']:.4f}"
    )


    print(
        "Meilleur epoch :",
        metrics[
            "best_epoch"
        ],
    )


    print(
        "Durée totale :",
        metrics[
            "training_duration_seconds"
        ],
        "secondes",
    )


    print(
        "Paramètres totaux :",
        metrics[
            "total_parameters"
        ],
    )


    if (
        args.architecture
        == "transformer"
    ):

        print(
            "Têtes attention :",
            metrics[
                "num_heads"
            ],
        )


    print(
        "Modèle :",
        best_model_path,
    )


    print("=" * 72)


    # ========================================================
    # Résultat exploité par Laravel
    # ========================================================

    print(
        "TALAT_RESULT_JSON="
        + json.dumps(
            metrics,
            ensure_ascii=False,
        )
    )


# ============================================================
# Point d'entrée
# ============================================================

if __name__ == "__main__":
    main()