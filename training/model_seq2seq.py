import random

import torch
import torch.nn as nn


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

        _, (
            hidden,
            cell,
        ) = self.lstm(embedded)

        return hidden, cell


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

        self.output_size = (
            output_size
        )

        self.embedding = nn.Embedding(
            output_size,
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

        self.fc = nn.Linear(
            hidden_dim,
            output_size,
        )


    def forward(
        self,
        token,
        hidden,
        cell,
    ):
        token = token.unsqueeze(1)

        embedded = self.dropout(
            self.embedding(token)
        )

        output, (
            hidden,
            cell,
        ) = self.lstm(
            embedded,
            (
                hidden,
                cell,
            ),
        )

        prediction = self.fc(
            output.squeeze(1)
        )

        return (
            prediction,
            hidden,
            cell,
        )


class Seq2Seq(nn.Module):
    def __init__(
        self,
        encoder: Encoder,
        decoder: Decoder,
        target_sos_index: int,
        target_eos_index: int,
    ):
        super().__init__()

        self.encoder = encoder
        self.decoder = decoder

        self.target_sos_index = (
            target_sos_index
        )

        self.target_eos_index = (
            target_eos_index
        )


    def forward(
        self,
        source,
        target,
        teacher_forcing_ratio=0.5,
    ):
        batch_size = (
            source.size(0)
        )

        target_length = (
            target.size(1)
        )

        output_size = (
            self.decoder.output_size
        )

        outputs = torch.zeros(
            batch_size,
            target_length,
            output_size,
            device=source.device,
        )

        hidden, cell = (
            self.encoder(source)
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
            ) = self.decoder(
                input_token,
                hidden,
                cell,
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

        hidden, cell = (
            self.encoder(source)
        )

        batch_size = (
            source.size(0)
        )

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

        for _ in range(max_length):

            (
                prediction,
                hidden,
                cell,
            ) = self.decoder(
                input_token,
                hidden,
                cell,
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