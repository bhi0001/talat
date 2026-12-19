import random

import torch
import torch.nn as nn
import torch.nn.functional as F


class Encoder(nn.Module):
    def __init__(
        self,
        input_size: int,
        embedding_dim: int,
        hidden_dim: int,
        num_layers: int,
        dropout: float,
        pad_index: int,
    ):
        super().__init__()

        self.hidden_dim = hidden_dim
        self.num_layers = num_layers

        self.embedding = nn.Embedding(
            input_size,
            embedding_dim,
            padding_idx=pad_index,
        )

        self.dropout = nn.Dropout(
            dropout
        )

        self.lstm = nn.LSTM(
            embedding_dim,
            hidden_dim,
            num_layers=num_layers,
            dropout=(
                dropout
                if num_layers > 1
                else 0.0
            ),
            batch_first=True,
        )


    def forward(
        self,
        source,
    ):
        embedded = self.dropout(
            self.embedding(source)
        )

        outputs, (
            hidden,
            cell,
        ) = self.lstm(
            embedded
        )

        return (
            outputs,
            hidden,
            cell,
        )


class BahdanauAttention(nn.Module):
    """
    Attention additive de type Bahdanau.

    Le décodeur calcule un score entre :
    - son état caché courant ;
    - chaque sortie de l'encodeur.

    Les scores sont transformés en poids
    d'attention avec softmax.
    """

    def __init__(
        self,
        hidden_dim: int,
    ):
        super().__init__()

        self.encoder_projection = nn.Linear(
            hidden_dim,
            hidden_dim,
            bias=False,
        )

        self.decoder_projection = nn.Linear(
            hidden_dim,
            hidden_dim,
            bias=False,
        )

        self.energy = nn.Linear(
            hidden_dim,
            1,
            bias=False,
        )


    def forward(
        self,
        decoder_hidden,
        encoder_outputs,
        source_mask=None,
    ):
        # decoder_hidden :
        # [batch, hidden_dim]

        # encoder_outputs :
        # [batch, source_length, hidden_dim]

        decoder_hidden = (
            decoder_hidden
            .unsqueeze(1)
        )

        energy = torch.tanh(
            self.encoder_projection(
                encoder_outputs
            )
            +
            self.decoder_projection(
                decoder_hidden
            )
        )

        scores = (
            self.energy(energy)
            .squeeze(-1)
        )

        if source_mask is not None:
            scores = scores.masked_fill(
                ~source_mask,
                float("-inf"),
            )

        attention_weights = F.softmax(
            scores,
            dim=1,
        )

        context = torch.bmm(
            attention_weights.unsqueeze(1),
            encoder_outputs,
        ).squeeze(1)

        return (
            context,
            attention_weights,
        )


class Decoder(nn.Module):
    def __init__(
        self,
        output_size: int,
        embedding_dim: int,
        hidden_dim: int,
        num_layers: int,
        dropout: float,
        pad_index: int,
    ):
        super().__init__()

        self.output_size = output_size

        self.embedding = nn.Embedding(
            output_size,
            embedding_dim,
            padding_idx=pad_index,
        )

        self.dropout = nn.Dropout(
            dropout
        )

        self.attention = BahdanauAttention(
            hidden_dim
        )

        self.lstm = nn.LSTM(
            embedding_dim + hidden_dim,
            hidden_dim,
            num_layers=num_layers,
            dropout=(
                dropout
                if num_layers > 1
                else 0.0
            ),
            batch_first=True,
        )

        self.fc = nn.Linear(
            hidden_dim
            + hidden_dim
            + embedding_dim,
            output_size,
        )


    def forward(
        self,
        token,
        hidden,
        cell,
        encoder_outputs,
        source_mask,
    ):
        embedded = self.dropout(
            self.embedding(token)
        )

        decoder_hidden = hidden[-1]

        context, attention_weights = (
            self.attention(
                decoder_hidden,
                encoder_outputs,
                source_mask,
            )
        )

        lstm_input = torch.cat(
            (
                embedded,
                context,
            ),
            dim=1,
        ).unsqueeze(1)

        output, (
            hidden,
            cell,
        ) = self.lstm(
            lstm_input,
            (
                hidden,
                cell,
            ),
        )

        output = output.squeeze(1)

        prediction_input = torch.cat(
            (
                output,
                context,
                embedded,
            ),
            dim=1,
        )

        prediction = self.fc(
            prediction_input
        )

        return (
            prediction,
            hidden,
            cell,
            attention_weights,
        )


class Seq2SeqAttention(nn.Module):
    def __init__(
        self,
        encoder: Encoder,
        decoder: Decoder,
        source_pad_index: int,
        target_sos_index: int,
        target_eos_index: int,
    ):
        super().__init__()

        self.encoder = encoder
        self.decoder = decoder

        self.source_pad_index = (
            source_pad_index
        )

        self.target_sos_index = (
            target_sos_index
        )

        self.target_eos_index = (
            target_eos_index
        )


    def create_source_mask(
        self,
        source,
    ):
        return (
            source
            != self.source_pad_index
        )


    def forward(
        self,
        source,
        target,
        teacher_forcing_ratio=0.5,
    ):
        batch_size = source.size(0)
        target_length = target.size(1)

        output_size = (
            self.decoder.output_size
        )

        outputs = torch.zeros(
            batch_size,
            target_length,
            output_size,
            device=source.device,
        )

        (
            encoder_outputs,
            hidden,
            cell,
        ) = self.encoder(
            source
        )

        source_mask = (
            self.create_source_mask(
                source
            )
        )

        input_token = target[:, 0]

        for step in range(
            1,
            target_length,
        ):
            (
                prediction,
                hidden,
                cell,
                _,
            ) = self.decoder(
                input_token,
                hidden,
                cell,
                encoder_outputs,
                source_mask,
            )

            outputs[:, step] = (
                prediction
            )

            teacher_force = (
                random.random()
                < teacher_forcing_ratio
            )

            predicted_token = (
                prediction.argmax(1)
            )

            input_token = (
                target[:, step]
                if teacher_force
                else predicted_token
            )

        return outputs


    @torch.no_grad()
    def translate(
        self,
        source,
        max_length=80,
    ):
        self.eval()

        (
            encoder_outputs,
            hidden,
            cell,
        ) = self.encoder(
            source
        )

        source_mask = (
            self.create_source_mask(
                source
            )
        )

        batch_size = source.size(0)

        input_token = torch.full(
            (
                batch_size,
            ),
            self.target_sos_index,
            dtype=torch.long,
            device=source.device,
        )

        generated = []

        finished = torch.zeros(
            batch_size,
            dtype=torch.bool,
            device=source.device,
        )

        for _ in range(
            max_length
        ):
            (
                prediction,
                hidden,
                cell,
                _,
            ) = self.decoder(
                input_token,
                hidden,
                cell,
                encoder_outputs,
                source_mask,
            )

            input_token = (
                prediction.argmax(1)
            )

            generated.append(
                input_token
            )

            finished |= (
                input_token
                == self.target_eos_index
            )

            if finished.all():
                break

        if not generated:
            return torch.empty(
                (
                    batch_size,
                    0,
                ),
                dtype=torch.long,
                device=source.device,
            )

        return torch.stack(
            generated,
            dim=1,
        )