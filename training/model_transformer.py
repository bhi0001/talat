from __future__ import annotations

import math

import torch
import torch.nn as nn
import torch.nn.functional as F


# =============================================================================
# Encodage positionnel
# =============================================================================

class PositionalEncoding(nn.Module):

    def __init__(
        self,
        d_model: int,
        dropout: float = 0.1,
        max_length: int = 5000,
    ):
        super().__init__()

        if d_model < 1:
            raise ValueError(
                "d_model doit être supérieur ou égal à 1."
            )

        if max_length < 1:
            raise ValueError(
                "max_length doit être supérieur ou égal à 1."
            )

        self.dropout = nn.Dropout(
            dropout
        )

        position = torch.arange(
            max_length,
            dtype=torch.float,
        ).unsqueeze(1)

        div_term = torch.exp(
            torch.arange(
                0,
                d_model,
                2,
                dtype=torch.float,
            )
            * (
                -math.log(10000.0)
                / d_model
            )
        )

        encoding = torch.zeros(
            max_length,
            d_model,
            dtype=torch.float,
        )

        encoding[
            :,
            0::2,
        ] = torch.sin(
            position
            * div_term
        )

        # -------------------------------------------------------------
        # Pour un d_model impair, la dernière composante cosinus
        # peut avoir une colonne de moins.
        # -------------------------------------------------------------

        cos_width = (
            encoding[
                :,
                1::2,
            ].shape[1]
        )

        if cos_width > 0:

            encoding[
                :,
                1::2,
            ] = torch.cos(
                position
                * div_term[
                    :cos_width
                ]
            )

        encoding = (
            encoding.unsqueeze(
                0
            )
        )

        self.register_buffer(
            "encoding",
            encoding,
        )


    def forward(
        self,
        x: torch.Tensor,
    ) -> torch.Tensor:

        sequence_length = (
            x.size(1)
        )

        if (
            sequence_length
            > self.encoding.size(1)
        ):
            raise RuntimeError(
                "La séquence dépasse la longueur maximale "
                "supportée par PositionalEncoding : "
                f"{sequence_length} > "
                f"{self.encoding.size(1)}."
            )

        x = (
            x
            + self.encoding[
                :,
                :sequence_length,
                :
            ]
        )

        return self.dropout(
            x
        )


# =============================================================================
# Transformer de traduction KÉLOU
# =============================================================================

class TransformerTranslationModel(nn.Module):

    def __init__(
        self,
        source_vocab_size: int,
        target_vocab_size: int,
        d_model: int,
        num_heads: int,
        num_layers: int,
        dropout: float,
        source_pad_index: int,
        target_pad_index: int,
        target_sos_index: int,
        target_eos_index: int,
        dim_feedforward: int = 1024,
    ):
        super().__init__()

        # =================================================================
        # Vérifications
        # =================================================================

        if source_vocab_size < 1:
            raise ValueError(
                "source_vocab_size doit être positif."
            )

        if target_vocab_size < 1:
            raise ValueError(
                "target_vocab_size doit être positif."
            )

        if d_model < 1:
            raise ValueError(
                "d_model doit être positif."
            )

        if num_heads < 1:
            raise ValueError(
                "num_heads doit être supérieur ou égal à 1."
            )

        if num_layers < 1:
            raise ValueError(
                "num_layers doit être supérieur ou égal à 1."
            )

        if dim_feedforward < 1:
            raise ValueError(
                "dim_feedforward doit être positif."
            )

        if (
            d_model
            % num_heads
            != 0
        ):
            raise ValueError(
                "d_model / embedding_dim doit être "
                "divisible par num_heads."
            )

        # =================================================================
        # Paramètres principaux
        # =================================================================

        self.d_model = int(
            d_model
        )

        self.source_vocab_size = int(
            source_vocab_size
        )

        self.target_vocab_size = int(
            target_vocab_size
        )

        self.source_pad_index = int(
            source_pad_index
        )

        self.target_pad_index = int(
            target_pad_index
        )

        self.target_sos_index = int(
            target_sos_index
        )

        self.target_eos_index = int(
            target_eos_index
        )

        # =================================================================
        # Embeddings
        # =================================================================

        self.source_embedding = nn.Embedding(
            source_vocab_size,
            d_model,
            padding_idx=
                source_pad_index,
        )

        self.target_embedding = nn.Embedding(
            target_vocab_size,
            d_model,
            padding_idx=
                target_pad_index,
        )

        # =================================================================
        # Encodage positionnel
        # =================================================================

        self.source_position = (
            PositionalEncoding(
                d_model=d_model,
                dropout=dropout,
            )
        )

        self.target_position = (
            PositionalEncoding(
                d_model=d_model,
                dropout=dropout,
            )
        )

        # =================================================================
        # Encoder
        # =================================================================

        encoder_layer = (
            nn.TransformerEncoderLayer(
                d_model=d_model,
                nhead=num_heads,
                dim_feedforward=
                    dim_feedforward,
                dropout=dropout,
                batch_first=True,
            )
        )

        self.encoder = (
            nn.TransformerEncoder(
                encoder_layer,
                num_layers=
                    num_layers,
            )
        )

        # =================================================================
        # Decoder
        # =================================================================

        decoder_layer = (
            nn.TransformerDecoderLayer(
                d_model=d_model,
                nhead=num_heads,
                dim_feedforward=
                    dim_feedforward,
                dropout=dropout,
                batch_first=True,
            )
        )

        self.decoder = (
            nn.TransformerDecoder(
                decoder_layer,
                num_layers=
                    num_layers,
            )
        )

        # =================================================================
        # Projection vers le vocabulaire cible
        # =================================================================

        self.output_layer = nn.Linear(
            d_model,
            target_vocab_size,
        )

        # =================================================================
        # Initialisation
        # =================================================================

        self._initialize_parameters()


    # =========================================================================
    # Initialisation des poids
    # =========================================================================

    def _initialize_parameters(
        self,
    ) -> None:

        for parameter in (
            self.parameters()
        ):

            if parameter.dim() > 1:

                nn.init.xavier_uniform_(
                    parameter
                )


    # =========================================================================
    # Masque causal
    # =========================================================================

    def generate_square_subsequent_mask(
        self,
        size: int,
        device,
    ) -> torch.Tensor:

        """
        Masque causal booléen.

        True signifie que la position future
        ne doit pas être visible.
        """

        return torch.triu(
            torch.ones(
                (
                    size,
                    size,
                ),
                dtype=torch.bool,
                device=device,
            ),
            diagonal=1,
        )


    # =========================================================================
    # Masques padding
    # =========================================================================

    def create_source_padding_mask(
        self,
        source: torch.Tensor,
    ) -> torch.Tensor:

        return (
            source
            == self.source_pad_index
        )


    def create_target_padding_mask(
        self,
        target: torch.Tensor,
    ) -> torch.Tensor:

        return (
            target
            == self.target_pad_index
        )


    # =========================================================================
    # Encoder
    # =========================================================================

    def encode(
        self,
        source: torch.Tensor,
    ) -> tuple[
        torch.Tensor,
        torch.Tensor,
    ]:

        source_padding_mask = (
            self.create_source_padding_mask(
                source
            )
        )

        source_embeddings = (
            self.source_embedding(
                source
            )
            * math.sqrt(
                self.d_model
            )
        )

        source_embeddings = (
            self.source_position(
                source_embeddings
            )
        )

        memory = self.encoder(
            source_embeddings,

            src_key_padding_mask=
                source_padding_mask,
        )

        return (
            memory,
            source_padding_mask,
        )


    # =========================================================================
    # Decoder
    # =========================================================================

    def decode(
        self,
        target: torch.Tensor,
        memory: torch.Tensor,
        source_padding_mask: torch.Tensor,
    ) -> torch.Tensor:

        target_padding_mask = (
            self.create_target_padding_mask(
                target
            )
        )

        target_mask = (
            self.generate_square_subsequent_mask(
                target.size(1),
                target.device,
            )
        )

        target_embeddings = (
            self.target_embedding(
                target
            )
            * math.sqrt(
                self.d_model
            )
        )

        target_embeddings = (
            self.target_position(
                target_embeddings
            )
        )

        decoder_output = self.decoder(
            tgt=
                target_embeddings,

            memory=
                memory,

            tgt_mask=
                target_mask,

            tgt_key_padding_mask=
                target_padding_mask,

            memory_key_padding_mask=
                source_padding_mask,
        )

        return self.output_layer(
            decoder_output
        )


    # =========================================================================
    # Forward Train / Validation
    # =========================================================================

    def forward(
        self,
        source: torch.Tensor,
        target: torch.Tensor,
        teacher_forcing_ratio: float = 1.0,
    ) -> torch.Tensor:

        """
        Forward du Transformer.

        teacher_forcing_ratio reste présent pour
        conserver l'interface commune avec les modèles
        Seq2Seq LSTM et Seq2Seq + Attention.

        Le Transformer utilise toujours la cible décalée.
        """

        # -----------------------------------------------------------------
        # Exemple :
        #
        # target :
        # <sos> je vais au marché <eos>
        #
        # target_input :
        # <sos> je vais au marché
        # -----------------------------------------------------------------

        target_input = (
            target[
                :,
                :-1
            ]
        )

        (
            memory,
            source_padding_mask,
        ) = self.encode(
            source
        )

        logits = self.decode(
            target_input,
            memory,
            source_padding_mask,
        )

        # -----------------------------------------------------------------
        # Compatibilité avec compute_loss() historique.
        #
        # Celui-ci ignore outputs[:, 0].
        # -----------------------------------------------------------------

        batch_size = (
            source.size(0)
        )

        output_size = (
            logits.size(-1)
        )

        prefix = torch.zeros(
            batch_size,
            1,
            output_size,

            device=
                logits.device,

            dtype=
                logits.dtype,
        )

        outputs = torch.cat(
            (
                prefix,
                logits,
            ),
            dim=1,
        )

        return outputs


    # =========================================================================
    # Décodage greedy historique
    # =========================================================================

    @torch.no_grad()
    def translate(
        self,
        source: torch.Tensor,
        max_length: int = 80,
    ) -> torch.Tensor:

        """
        Décodage greedy historique KÉLOU.

        Cette méthode est volontairement conservée
        pour assurer la rétrocompatibilité.
        """

        if max_length < 1:

            raise ValueError(
                "max_length doit être supérieur à zéro."
            )

        self.eval()

        (
            memory,
            source_padding_mask,
        ) = self.encode(
            source
        )

        batch_size = (
            source.size(0)
        )

        generated = torch.full(
            (
                batch_size,
                1,
            ),

            self.target_sos_index,

            dtype=torch.long,

            device=
                source.device,
        )

        finished = torch.zeros(
            batch_size,

            dtype=torch.bool,

            device=
                source.device,
        )

        for _ in range(
            max_length
        ):

            logits = self.decode(
                generated,
                memory,
                source_padding_mask,
            )

            next_token = (
                logits[
                    :,
                    -1,
                    :
                ]
                .argmax(
                    dim=-1
                )
            )

            # -------------------------------------------------------------
            # Une séquence terminée reste terminée.
            # -------------------------------------------------------------

            next_token = torch.where(
                finished,

                torch.full_like(
                    next_token,
                    self.target_eos_index,
                ),

                next_token,
            )

            generated = torch.cat(
                (
                    generated,
                    next_token.unsqueeze(
                        1
                    ),
                ),
                dim=1,
            )

            finished |= (
                next_token
                == self.target_eos_index
            )

            if finished.all():
                break

        # Suppression du <sos>.
        return generated[
            :,
            1:
        ]


    # =========================================================================
    # Utilitaires Beam Search
    # =========================================================================

    def _length_penalty(
        self,
        length: int,
        alpha: float,
    ) -> float:

        """
        Length penalty inspirée de GNMT.

        alpha = 0 :
            aucune pénalité.

        alpha > 0 :
            évite de favoriser excessivement
            les séquences très courtes.
        """

        if alpha <= 0.0:

            return 1.0

        effective_length = max(
            int(
                length
            ),
            1,
        )

        return (
            (
                5.0
                + effective_length
            )
            / 6.0
        ) ** alpha


    def _normalized_beam_score(
        self,
        log_probability: float,
        sequence_length: int,
        length_penalty: float,
    ) -> float:

        penalty = (
            self._length_penalty(
                length=
                    sequence_length,

                alpha=
                    length_penalty,
            )
        )

        return (
            log_probability
            / penalty
        )


    def _get_banned_tokens_for_ngram(
        self,
        token_ids: list[int],
        no_repeat_ngram_size: int,
    ) -> set[int]:

        """
        Retourne les tokens qui produiraient
        un n-gram déjà présent dans la séquence.

        Exemple pour n=3 :

        A B C A B

        après le préfixe A B,
        C sera interdit s'il recrée A B C.
        """

        n = int(
            no_repeat_ngram_size
        )

        if n <= 0:

            return set()

        # On ignore <sos> pour l'analyse des répétitions.
        sequence = [
            int(
                token
            )
            for token
            in token_ids

            if (
                int(token)
                != self.target_sos_index
            )
        ]

        if (
            len(sequence)
            + 1
            < n
        ):

            return set()

        generated_ngrams: dict[
            tuple[int, ...],
            set[int],
        ] = {}

        if n == 1:

            return set(
                sequence
            )

        for index in range(
            len(sequence)
            - n
            + 1
        ):

            ngram = tuple(
                sequence[
                    index:
                    index + n
                ]
            )

            prefix = (
                ngram[
                    :-1
                ]
            )

            next_token = (
                ngram[
                    -1
                ]
            )

            generated_ngrams.setdefault(
                prefix,
                set(),
            ).add(
                next_token
            )

        current_prefix = tuple(
            sequence[
                -(
                    n - 1
                ):
            ]
        )

        return (
            generated_ngrams.get(
                current_prefix,
                set(),
            )
        )


    def _apply_generation_constraints(
        self,
        log_probabilities: torch.Tensor,
        generated_tokens: list[int],
        no_repeat_ngram_size: int,
    ) -> torch.Tensor:

        """
        Applique les contraintes de génération
        avant la sélection des prochains tokens.
        """

        constrained = (
            log_probabilities.clone()
        )

        # -------------------------------------------------------------
        # PAD et SOS ne doivent jamais être générés.
        # -------------------------------------------------------------

        if (
            0
            <= self.target_pad_index
            < constrained.numel()
        ):

            constrained[
                self.target_pad_index
            ] = float(
                "-inf"
            )

        if (
            0
            <= self.target_sos_index
            < constrained.numel()
        ):

            constrained[
                self.target_sos_index
            ] = float(
                "-inf"
            )

        # -------------------------------------------------------------
        # Blocage des n-grams répétés.
        # -------------------------------------------------------------

        banned_tokens = (
            self._get_banned_tokens_for_ngram(
                token_ids=
                    generated_tokens,

                no_repeat_ngram_size=
                    no_repeat_ngram_size,
            )
        )

        for token_id in banned_tokens:

            if (
                0
                <= token_id
                < constrained.numel()
            ):

                constrained[
                    token_id
                ] = float(
                    "-inf"
                )

        return constrained


    # =========================================================================
    # Beam Search pour une phrase
    # =========================================================================

    @torch.no_grad()
    def _beam_search_single(
        self,
        memory: torch.Tensor,
        source_padding_mask: torch.Tensor,
        device: torch.device,
        max_length: int,
        beam_size: int,
        length_penalty: float,
        no_repeat_ngram_size: int,
    ) -> list[int]:

        """
        Beam Search sur un seul exemple.

        Retourne les IDs sans le token <sos>.
        """

        # Chaque beam contient :
        #
        # {
        #     "tokens": [...],
        #     "log_probability": float,
        #     "finished": bool,
        # }

        beams = [
            {
                "tokens": [
                    self.target_sos_index
                ],

                "log_probability":
                    0.0,

                "finished":
                    False,
            }
        ]

        for _ in range(
            max_length
        ):

            candidates = []

            all_finished = True

            for beam in beams:

                tokens = beam[
                    "tokens"
                ]

                log_probability = float(
                    beam[
                        "log_probability"
                    ]
                )

                finished = bool(
                    beam[
                        "finished"
                    ]
                )

                # ---------------------------------------------------------
                # Une hypothèse terminée reste candidate.
                # ---------------------------------------------------------

                if finished:

                    candidates.append(
                        beam
                    )

                    continue

                all_finished = False

                target_tensor = torch.tensor(
                    [
                        tokens
                    ],

                    dtype=torch.long,

                    device=device,
                )

                logits = self.decode(
                    target_tensor,
                    memory,
                    source_padding_mask,
                )

                next_logits = (
                    logits[
                        0,
                        -1,
                        :
                    ]
                )

                next_log_probabilities = (
                    F.log_softmax(
                        next_logits,
                        dim=-1,
                    )
                )

                next_log_probabilities = (
                    self._apply_generation_constraints(
                        log_probabilities=
                            next_log_probabilities,

                        generated_tokens=
                            tokens,

                        no_repeat_ngram_size=
                            no_repeat_ngram_size,
                    )
                )

                # ---------------------------------------------------------
                # On ne garde que les beam_size meilleurs tokens
                # pour cette hypothèse.
                # ---------------------------------------------------------

                top_k = min(
                    beam_size,
                    next_log_probabilities.numel(),
                )

                (
                    top_scores,
                    top_indices,
                ) = torch.topk(
                    next_log_probabilities,
                    k=top_k,
                )

                for (
                    token_score,
                    token_index,
                ) in zip(
                    top_scores.tolist(),
                    top_indices.tolist(),
                ):

                    if not math.isfinite(
                        float(
                            token_score
                        )
                    ):
                        continue

                    token_index = int(
                        token_index
                    )

                    new_tokens = (
                        tokens
                        + [
                            token_index
                        ]
                    )

                    new_log_probability = (
                        log_probability
                        + float(
                            token_score
                        )
                    )

                    candidates.append(
                        {
                            "tokens":
                                new_tokens,

                            "log_probability":
                                new_log_probability,

                            "finished":
                                (
                                    token_index
                                    == self.target_eos_index
                                ),
                        }
                    )

            if all_finished:
                break

            if not candidates:

                raise RuntimeError(
                    "Beam Search : aucune hypothèse "
                    "valide n'a pu être générée."
                )

            # -------------------------------------------------------------
            # Classement global des hypothèses.
            #
            # On retire <sos> du calcul de longueur.
            # -------------------------------------------------------------

            candidates.sort(
                key=lambda candidate:
                    self._normalized_beam_score(
                        log_probability=
                            float(
                                candidate[
                                    "log_probability"
                                ]
                            ),

                        sequence_length=
                            max(
                                len(
                                    candidate[
                                        "tokens"
                                    ]
                                )
                                - 1,
                                1,
                            ),

                        length_penalty=
                            length_penalty,
                    ),
                reverse=True,
            )

            beams = candidates[
                :beam_size
            ]

            if all(
                beam[
                    "finished"
                ]
                for beam in beams
            ):
                break

        # =================================================================
        # Choix final
        # =================================================================

        finished_beams = [
            beam
            for beam in beams
            if beam[
                "finished"
            ]
        ]

        # Si aucune hypothèse n'a généré EOS,
        # on choisit malgré tout le meilleur beam.
        final_pool = (
            finished_beams
            if finished_beams
            else beams
        )

        best_beam = max(
            final_pool,

            key=lambda candidate:
                self._normalized_beam_score(
                    log_probability=
                        float(
                            candidate[
                                "log_probability"
                            ]
                        ),

                    sequence_length=
                        max(
                            len(
                                candidate[
                                    "tokens"
                                ]
                            )
                            - 1,
                            1,
                        ),

                    length_penalty=
                        length_penalty,
                ),
        )

        # Suppression de <sos>.
        return [
            int(
                token
            )
            for token
            in best_beam[
                "tokens"
            ][1:]
        ]


    # =========================================================================
    # Beam Search public
    # =========================================================================

    @torch.no_grad()
    def translate_beam(
        self,
        source: torch.Tensor,
        max_length: int = 80,
        beam_size: int = 5,
        length_penalty: float = 0.8,
        no_repeat_ngram_size: int = 3,
    ) -> torch.Tensor:

        """
        Traduction avec Beam Search.

        Paramètres
        ----------
        source
            Tensor [batch, source_length].

        max_length
            Nombre maximal de tokens générés.

        beam_size
            Nombre d'hypothèses conservées.

        length_penalty
            Contrôle la préférence pour les phrases
            courtes ou longues.

        no_repeat_ngram_size
            Interdit la répétition exacte d'un n-gram.

            0 = désactivé
            2 = bigram
            3 = trigram recommandé pour KÉLOU
        """

        if max_length < 1:

            raise ValueError(
                "max_length doit être supérieur à zéro."
            )

        if beam_size < 1:

            raise ValueError(
                "beam_size doit être supérieur ou égal à 1."
            )

        if length_penalty < 0:

            raise ValueError(
                "length_penalty doit être supérieur "
                "ou égal à zéro."
            )

        if no_repeat_ngram_size < 0:

            raise ValueError(
                "no_repeat_ngram_size doit être "
                "supérieur ou égal à zéro."
            )

        self.eval()

        (
            memory,
            source_padding_mask,
        ) = self.encode(
            source
        )

        batch_size = int(
            source.size(0)
        )

        generated_sequences = []

        # -----------------------------------------------------------------
        # Le Beam Search est réalisé indépendamment pour
        # chaque phrase du batch.
        #
        # Pour l'inférence interactive KÉLOU,
        # batch_size vaut normalement 1.
        # -----------------------------------------------------------------

        for batch_index in range(
            batch_size
        ):

            sample_memory = (
                memory[
                    batch_index:
                    batch_index + 1
                ]
            )

            sample_source_padding_mask = (
                source_padding_mask[
                    batch_index:
                    batch_index + 1
                ]
            )

            generated = (
                self._beam_search_single(
                    memory=
                        sample_memory,

                    source_padding_mask=
                        sample_source_padding_mask,

                    device=
                        source.device,

                    max_length=
                        max_length,

                    beam_size=
                        beam_size,

                    length_penalty=
                        length_penalty,

                    no_repeat_ngram_size=
                        no_repeat_ngram_size,
                )
            )

            generated_sequences.append(
                generated
            )

        # -----------------------------------------------------------------
        # Padding pour pouvoir retourner un tensor [batch, max_generated].
        # -----------------------------------------------------------------

        maximum_generated_length = max(
            (
                len(
                    sequence
                )
                for sequence
                in generated_sequences
            ),
            default=1,
        )

        output = torch.full(
            (
                batch_size,
                maximum_generated_length,
            ),

            fill_value=
                self.target_pad_index,

            dtype=torch.long,

            device=
                source.device,
        )

        for (
            batch_index,
            sequence,
        ) in enumerate(
            generated_sequences
        ):

            if not sequence:
                continue

            output[
                batch_index,
                :len(sequence),
            ] = torch.tensor(
                sequence,

                dtype=torch.long,

                device=
                    source.device,
            )

        return output