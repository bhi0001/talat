from __future__ import annotations

import re
import sqlite3

from collections import Counter
from pathlib import Path
from typing import Any, Protocol, runtime_checkable

import sentencepiece as spm
import torch

from torch.nn.utils.rnn import pad_sequence
from torch.utils.data import Dataset


# =============================================================================
# Chemins
# =============================================================================

PROJECT_ROOT = (
    Path(__file__)
    .resolve()
    .parent
    .parent
)

DEFAULT_DB_PATH = (
    PROJECT_ROOT
    / "database"
    / "database.sqlite"
)


# =============================================================================
# Tokens spéciaux
# =============================================================================

PAD_TOKEN = "<pad>"
UNK_TOKEN = "<unk>"
SOS_TOKEN = "<sos>"
EOS_TOKEN = "<eos>"


SPECIAL_TOKENS = [
    PAD_TOKEN,
    UNK_TOKEN,
    SOS_TOKEN,
    EOS_TOKEN,
]


# =============================================================================
# Normalisation
# =============================================================================

def normalize_text(
    text: str,
) -> str:
    """
    Normalisation historique KÉLOU.

    Cette fonction reste volontairement légère afin
    de préserver la compatibilité avec les anciens
    modèles entraînés avec le tokenizer mot-par-mot.
    """

    if text is None:
        return ""

    text = str(
        text
    ).strip()

    text = re.sub(
        r"\s+",
        " ",
        text,
    )

    return text


def normalize_source_text(
    text: str,
) -> str:
    """
    Normalisation KÉLOU pour la source romanisée.

    - passage en minuscules ;
    - uniformisation des apostrophes ;
    - suppression des espaces multiples.
    """

    if text is None:
        return ""

    text = str(
        text
    )

    text = (
        text
        .strip()
        .lower()
        .replace("’", "'")
        .replace("‘", "'")
        .replace("`", "'")
    )

    text = re.sub(
        r"\s+",
        " ",
        text,
    )

    return text


def normalize_target_text(
    text: str,
) -> str:
    """
    Normalisation légère du français.
    """

    if text is None:
        return ""

    text = str(
        text
    )

    text = (
        text
        .strip()
        .replace("’", "'")
        .replace("‘", "'")
        .replace("`", "'")
    )

    text = re.sub(
        r"\s+",
        " ",
        text,
    )

    text = re.sub(
        r"\s+([,.;:!?])",
        r"\1",
        text,
    )

    return text


# =============================================================================
# Tokenisation historique
# =============================================================================

def tokenize(
    text: str,
) -> list[str]:
    """
    Tokenisation historique KÉLOU par espaces.
    """

    text = normalize_text(
        text
    )

    if not text:
        return []

    return text.split()


# =============================================================================
# Interface commune
# =============================================================================

@runtime_checkable
class TokenizerProtocol(
    Protocol
):
    @property
    def pad_index(
        self,
    ) -> int:
        ...


    @property
    def unk_index(
        self,
    ) -> int:
        ...


    @property
    def sos_index(
        self,
    ) -> int:
        ...


    @property
    def eos_index(
        self,
    ) -> int:
        ...


    def __len__(
        self,
    ) -> int:
        ...


    def encode(
        self,
        text: str,
        add_special_tokens: bool = True,
    ) -> list[int]:
        ...


    def decode(
        self,
        indices,
        remove_special_tokens: bool = True,
    ) -> str:
        ...


# =============================================================================
# Vocabulary historique mot-par-mot
# =============================================================================

class Vocabulary:
    """
    Vocabulaire historique KÉLOU.

    Cette classe est conservée pour assurer
    la compatibilité avec les anciens checkpoints.
    """

    tokenizer_type = "word"

    def __init__(
        self,
        min_frequency: int = 1,
    ):
        self.min_frequency = (
            min_frequency
        )

        self.token_to_index = {}
        self.index_to_token = {}

        for (
            index,
            token,
        ) in enumerate(
            SPECIAL_TOKENS
        ):
            self.token_to_index[
                token
            ] = index

            self.index_to_token[
                index
            ] = token


    @property
    def pad_index(
        self,
    ) -> int:

        return self.token_to_index[
            PAD_TOKEN
        ]


    @property
    def unk_index(
        self,
    ) -> int:

        return self.token_to_index[
            UNK_TOKEN
        ]


    @property
    def sos_index(
        self,
    ) -> int:

        return self.token_to_index[
            SOS_TOKEN
        ]


    @property
    def eos_index(
        self,
    ) -> int:

        return self.token_to_index[
            EOS_TOKEN
        ]


    def __len__(
        self,
    ) -> int:

        return len(
            self.token_to_index
        )


    def build(
        self,
        sentences: list[str],
    ) -> None:

        counter = Counter()

        for sentence in sentences:

            counter.update(
                tokenize(
                    sentence
                )
            )

        for (
            token,
            frequency,
        ) in counter.items():

            if (
                frequency
                < self.min_frequency
            ):
                continue

            if (
                token
                in self.token_to_index
            ):
                continue

            index = len(
                self.token_to_index
            )

            self.token_to_index[
                token
            ] = index

            self.index_to_token[
                index
            ] = token


    def encode(
        self,
        text: str,
        add_special_tokens: bool = True,
    ) -> list[int]:

        tokens = tokenize(
            text
        )

        indices = [
            self.token_to_index.get(
                token,
                self.unk_index,
            )
            for token in tokens
        ]

        if add_special_tokens:

            indices = (
                [
                    self.sos_index
                ]
                + indices
                + [
                    self.eos_index
                ]
            )

        return indices


    def decode(
        self,
        indices,
        remove_special_tokens: bool = True,
    ) -> str:

        tokens = []

        for raw_index in indices:

            index = int(
                raw_index
            )

            token = (
                self.index_to_token.get(
                    index,
                    UNK_TOKEN,
                )
            )

            if remove_special_tokens:

                if token == EOS_TOKEN:
                    break

                if token in {
                    PAD_TOKEN,
                    SOS_TOKEN,
                }:
                    continue

            tokens.append(
                token
            )

        return " ".join(
            tokens
        )


    def to_dict(
        self,
    ) -> dict[str, Any]:

        return {
            "tokenizer_type":
                "word",

            "min_frequency":
                self.min_frequency,

            "token_to_index":
                self.token_to_index,
        }


    @classmethod
    def from_dict(
        cls,
        data: dict[str, Any],
    ) -> "Vocabulary":

        if (
            "token_to_index"
            not in data
        ):
            raise ValueError(
                "Configuration Vocabulary invalide : "
                "token_to_index absent."
            )

        vocabulary = cls(
            min_frequency=data.get(
                "min_frequency",
                1,
            )
        )

        vocabulary.token_to_index = {
            str(token):
                int(index)

            for (
                token,
                index,
            )
            in data[
                "token_to_index"
            ].items()
        }

        vocabulary.index_to_token = {
            index:
                token

            for (
                token,
                index,
            )
            in vocabulary
            .token_to_index
            .items()
        }

        return vocabulary


# =============================================================================
# SentencePiece / BPE
# =============================================================================

class SentencePieceVocabulary:
    """
    Adaptateur SentencePiece compatible avec KÉLOU.

    Convention spéciale :

        <pad> = 0
        <unk> = 1
        <sos> = 2
        <eos> = 3
    """

    tokenizer_type = "sentencepiece"

    def __init__(
        self,
        model_path: Path | str,
        *,
        lowercase: bool = False,
        side: str = "source",
    ):
        self.model_path = (
            Path(
                model_path
            )
            .expanduser()
            .resolve()
        )

        if not self.model_path.is_file():

            raise FileNotFoundError(
                "Modèle SentencePiece introuvable : "
                f"{self.model_path}"
            )

        self.lowercase = bool(
            lowercase
        )

        self.side = str(
            side
        )

        if self.side not in {
            "source",
            "target",
        }:
            raise ValueError(
                "side doit être "
                "'source' ou 'target'."
            )

        self.processor = (
            spm.SentencePieceProcessor()
        )

        loaded = (
            self.processor.load(
                str(
                    self.model_path
                )
            )
        )

        if not loaded:
            raise RuntimeError(
                "Impossible de charger le modèle "
                f"SentencePiece : {self.model_path}"
            )

        self._validate_special_tokens()


    def _validate_special_tokens(
        self,
    ) -> None:

        expected = {
            PAD_TOKEN: 0,
            UNK_TOKEN: 1,
            SOS_TOKEN: 2,
            EOS_TOKEN: 3,
        }

        for (
            token,
            expected_id,
        ) in expected.items():

            actual_id = (
                self.processor.piece_to_id(
                    token
                )
            )

            if (
                actual_id
                != expected_id
            ):
                raise RuntimeError(
                    "Tokenizer SentencePiece "
                    "incompatible avec KÉLOU : "
                    f"{token} devrait avoir "
                    f"l'ID {expected_id}, "
                    f"mais possède {actual_id}."
                )


    @property
    def pad_index(
        self,
    ) -> int:

        return int(
            self.processor.pad_id()
        )


    @property
    def unk_index(
        self,
    ) -> int:

        return int(
            self.processor.unk_id()
        )


    @property
    def sos_index(
        self,
    ) -> int:

        return int(
            self.processor.bos_id()
        )


    @property
    def eos_index(
        self,
    ) -> int:

        return int(
            self.processor.eos_id()
        )


    def __len__(
        self,
    ) -> int:

        return int(
            self.processor.get_piece_size()
        )


    def normalize(
        self,
        text: str,
    ) -> str:

        if self.side == "source":

            normalized = (
                normalize_source_text(
                    text
                )
            )

            if self.lowercase:
                normalized = (
                    normalized.lower()
                )

            return normalized

        normalized = (
            normalize_target_text(
                text
            )
        )

        if self.lowercase:
            normalized = (
                normalized.lower()
            )

        return normalized


    def encode(
        self,
        text: str,
        add_special_tokens: bool = True,
    ) -> list[int]:

        normalized = (
            self.normalize(
                text
            )
        )

        if not normalized:

            if add_special_tokens:
                return [
                    self.sos_index,
                    self.eos_index,
                ]

            return []

        indices = list(
            self.processor.encode(
                normalized,
                out_type=int,
            )
        )

        if add_special_tokens:

            indices = (
                [
                    self.sos_index
                ]
                + indices
                + [
                    self.eos_index
                ]
            )

        return [
            int(index)
            for index in indices
        ]


    def decode(
        self,
        indices,
        remove_special_tokens: bool = True,
    ) -> str:

        clean_indices = []

        for raw_index in indices:

            index = int(
                raw_index
            )

            if remove_special_tokens:

                if index == self.eos_index:
                    break

                if index in {
                    self.pad_index,
                    self.sos_index,
                }:
                    continue

            clean_indices.append(
                index
            )

        if not clean_indices:
            return ""

        decoded = (
            self.processor.decode(
                clean_indices
            )
        )

        if self.side == "target":
            return normalize_target_text(
                decoded
            )

        return normalize_source_text(
            decoded
        )


    def pieces(
        self,
        text: str,
    ) -> list[str]:

        normalized = (
            self.normalize(
                text
            )
        )

        if not normalized:
            return []

        return list(
            self.processor.encode(
                normalized,
                out_type=str,
            )
        )


    def ids(
        self,
        text: str,
    ) -> list[int]:

        normalized = (
            self.normalize(
                text
            )
        )

        if not normalized:
            return []

        return [
            int(index)
            for index
            in self.processor.encode(
                normalized,
                out_type=int,
            )
        ]


    def to_dict(
        self,
    ) -> dict[str, Any]:

        return {
            "tokenizer_type":
                "sentencepiece",

            "model_path":
                str(
                    self.model_path
                ),

            "lowercase":
                self.lowercase,

            "side":
                self.side,

            "vocab_size":
                len(
                    self
                ),
        }


    @classmethod
    def from_dict(
        cls,
        data: dict[str, Any],
    ) -> "SentencePieceVocabulary":

        model_path = (
            data.get(
                "model_path"
            )
        )

        if not model_path:
            raise ValueError(
                "model_path absent de la "
                "configuration SentencePiece."
            )

        return cls(
            model_path=model_path,

            lowercase=bool(
                data.get(
                    "lowercase",
                    False,
                )
            ),

            side=data.get(
                "side",
                "source",
            ),
        )


# =============================================================================
# Factory tokenizer
# =============================================================================

def tokenizer_from_dict(
    data: dict[str, Any],
) -> TokenizerProtocol:
    """
    Reconstruit automatiquement le tokenizer
    depuis un checkpoint KÉLOU.

    Compatibilité :
    - anciens checkpoints word ;
    - nouveaux checkpoints SentencePiece.
    """

    if not isinstance(
        data,
        dict,
    ):
        raise TypeError(
            "La configuration du tokenizer "
            "doit être un dictionnaire."
        )

    tokenizer_type = (
        data.get(
            "tokenizer_type",
            "word",
        )
    )

    if tokenizer_type == "word":

        return Vocabulary.from_dict(
            data
        )

    if (
        tokenizer_type
        == "sentencepiece"
    ):

        return (
            SentencePieceVocabulary
            .from_dict(
                data
            )
        )

    raise ValueError(
        "Type de tokenizer inconnu : "
        f"{tokenizer_type}"
    )


# =============================================================================
# Chargement des splits SQLite
# =============================================================================

def load_split_from_database(
    dataset_version_id: int,
    split: str,
    database_path: Path | str = DEFAULT_DB_PATH,
) -> list[dict[str, Any]]:
    """
    Charge exactement les splits existants.

    Aucun découpage aléatoire n'est réalisé ici.
    """

    valid_splits = {
        "train",
        "validation",
        "test",
    }

    if split not in valid_splits:

        raise ValueError(
            f"Split invalide : "
            f"{split}"
        )

    database_path = (
        Path(
            database_path
        )
        .expanduser()
        .resolve()
    )

    if not database_path.is_file():

        raise FileNotFoundError(
            f"Base SQLite introuvable : "
            f"{database_path}"
        )

    connection = sqlite3.connect(
        str(
            database_path
        )
    )

    connection.row_factory = (
        sqlite3.Row
    )

    try:

        rows = connection.execute(
            """
            SELECT
                dse.id AS split_entry_id,
                dse.dataset_version_id,
                dse.corpus_entry_id,
                dse.split,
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

        source = normalize_text(
            row[
                "ar_td_latin"
            ]
        )

        target = normalize_text(
            row[
                "fr"
            ]
        )

        if (
            not source
            or not target
        ):
            continue

        entries.append(
            {
                "corpus_entry_id":
                    int(
                        row[
                            "corpus_entry_id"
                        ]
                    ),

                "source":
                    source,

                "target":
                    target,
            }
        )

    return entries


# =============================================================================
# Dataset PyTorch
# =============================================================================

class TranslationDataset(
    Dataset
):
    def __init__(
        self,
        entries,
        source_vocabulary: TokenizerProtocol,
        target_vocabulary: TokenizerProtocol,
    ):
        self.entries = entries

        self.source_vocabulary = (
            source_vocabulary
        )

        self.target_vocabulary = (
            target_vocabulary
        )


    def __len__(
        self,
    ) -> int:

        return len(
            self.entries
        )


    def __getitem__(
        self,
        index,
    ):
        entry = (
            self.entries[
                index
            ]
        )

        source_indices = (
            self.source_vocabulary.encode(
                entry[
                    "source"
                ]
            )
        )

        target_indices = (
            self.target_vocabulary.encode(
                entry[
                    "target"
                ]
            )
        )

        return {
            "corpus_entry_id":
                entry[
                    "corpus_entry_id"
                ],

            "source":
                torch.tensor(
                    source_indices,
                    dtype=torch.long,
                ),

            "target":
                torch.tensor(
                    target_indices,
                    dtype=torch.long,
                ),

            "source_text":
                entry[
                    "source"
                ],

            "target_text":
                entry[
                    "target"
                ],
        }


# =============================================================================
# Collator
# =============================================================================

class TranslationCollator:
    def __init__(
        self,
        source_pad_index: int,
        target_pad_index: int,
    ):
        self.source_pad_index = int(
            source_pad_index
        )

        self.target_pad_index = int(
            target_pad_index
        )


    def __call__(
        self,
        batch,
    ):
        if not batch:

            raise ValueError(
                "Le batch est vide."
            )

        sources = [
            item[
                "source"
            ]
            for item in batch
        ]

        targets = [
            item[
                "target"
            ]
            for item in batch
        ]

        source_lengths = (
            torch.tensor(
                [
                    len(
                        source
                    )
                    for source
                    in sources
                ],
                dtype=torch.long,
            )
        )

        target_lengths = (
            torch.tensor(
                [
                    len(
                        target
                    )
                    for target
                    in targets
                ],
                dtype=torch.long,
            )
        )

        sources = pad_sequence(
            sources,
            batch_first=True,
            padding_value=
                self.source_pad_index,
        )

        targets = pad_sequence(
            targets,
            batch_first=True,
            padding_value=
                self.target_pad_index,
        )

        return {
            "source":
                sources,

            "target":
                targets,

            "source_lengths":
                source_lengths,

            "target_lengths":
                target_lengths,

            "source_texts":
                [
                    item[
                        "source_text"
                    ]
                    for item
                    in batch
                ],

            "target_texts":
                [
                    item[
                        "target_text"
                    ]
                    for item
                    in batch
                ],

            "corpus_entry_ids":
                [
                    item[
                        "corpus_entry_id"
                    ]
                    for item
                    in batch
                ],
        }