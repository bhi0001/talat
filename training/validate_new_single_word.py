from __future__ import annotations

import csv
import hashlib
import re
from collections import Counter
from pathlib import Path


# ============================================================================
# CONFIGURATION
# ============================================================================

ROOT = Path(__file__).resolve().parents[1]

CAMPAIGN_DIR = (
    ROOT
    / "training"
    / "output"
    / "hybrid_independent_campaign_01"
)

WORK_FILE = (
    CAMPAIGN_DIR
    / "new_single_word_validation_work.csv"
)

FROZEN_CORPUS_FILE = (
    CAMPAIGN_DIR
    / "frozen_corpus_sources_9661.csv"
)

FROZEN_CORPUS_EXPECTED_COUNT = 9661

FROZEN_CORPUS_EXPECTED_SHA256 = (
    "817e637ac43e7d35813313f89895e39255b127fa42e7e2cfe0676d79fea9ba8f"
)

GLOBAL_LEXICON = (
    ROOT
    / "training"
    / "output"
    / "kelou_lexicon"
    / "lexicon_high_confidence.csv"
)

TRAIN_V6_LEXICON = (
    ROOT
    / "training"
    / "output"
    / "kelou_lexicon_train_v6"
    / "lexicon_high_confidence_train_v6.csv"
)


# ============================================================================
# NORMALISATION
# ============================================================================

def normalize(text: str) -> str:
    return " ".join(
        (text or "")
        .strip()
        .lower()
        .split()
    )


# ============================================================================
# SHA-256
# ============================================================================

def sha256_file(path: Path) -> str:

    digest = hashlib.sha256()

    with path.open("rb") as f:

        for chunk in iter(
            lambda: f.read(1024 * 1024),
            b"",
        ):
            digest.update(chunk)

    return digest.hexdigest()


# ============================================================================
# UTILITAIRES CSV
# ============================================================================

def get_value(
    row: dict,
    names: list[str],
    default: str = "",
) -> str:

    for name in names:

        value = row.get(name)

        if value not in (None, ""):
            return str(value).strip()

    return default


def load_csv_sources(
    path: Path,
) -> set[str]:

    if not path.exists():
        raise FileNotFoundError(
            f"Fichier absent : {path}"
        )

    sources: set[str] = set()

    with path.open(
        encoding="utf-8",
        newline="",
    ) as f:

        reader = csv.DictReader(f)

        for row in reader:

            source = get_value(
                row,
                [
                    "source",
                    "ar_td_latin",
                    "source_text",
                    "arabic_td",
                    "input",
                ],
            )

            source = normalize(source)

            if source:
                sources.add(source)

    return sources


# ============================================================================
# SNAPSHOT GELÉ
# ============================================================================

def load_frozen_corpus_sources() -> set[str]:

    if not FROZEN_CORPUS_FILE.exists():
        raise FileNotFoundError(
            "Snapshot du corpus gelé absent : "
            f"{FROZEN_CORPUS_FILE}"
        )

    actual_sha256 = sha256_file(
        FROZEN_CORPUS_FILE
    )

    if (
        actual_sha256
        != FROZEN_CORPUS_EXPECTED_SHA256
    ):
        raise RuntimeError(
            "INTÉGRITÉ DU SNAPSHOT COMPROMISE.\n"
            f"SHA attendu : "
            f"{FROZEN_CORPUS_EXPECTED_SHA256}\n"
            f"SHA obtenu  : {actual_sha256}\n"
            "Validation interrompue."
        )

    sources: set[str] = set()

    with FROZEN_CORPUS_FILE.open(
        encoding="utf-8",
        newline="",
    ) as f:

        reader = csv.DictReader(f)

        fieldnames = reader.fieldnames or []

        if "source_normalized" not in fieldnames:
            raise RuntimeError(
                "Colonne 'source_normalized' "
                "absente du snapshot gelé."
            )

        for row in reader:

            source = normalize(
                row.get(
                    "source_normalized",
                    "",
                )
            )

            if source:
                sources.add(source)

    if (
        len(sources)
        != FROZEN_CORPUS_EXPECTED_COUNT
    ):
        raise RuntimeError(
            "Nombre de sources incohérent "
            "dans le snapshot gelé.\n"
            f"Attendu : "
            f"{FROZEN_CORPUS_EXPECTED_COUNT}\n"
            f"Obtenu  : {len(sources)}"
        )

    return sources


# ============================================================================
# VALIDATION DU FORMAT
# ============================================================================

def is_single_word(
    text: str,
) -> bool:

    text = normalize(text)

    if not text:
        return False

    if len(text.split()) != 1:
        return False

    return bool(
        re.fullmatch(
            r"[a-zA-ZÀ-ÿ'’-]+",
            text,
        )
    )


def normalize_boolean(
    value: str,
) -> bool:

    return normalize(value) in {
        "1",
        "true",
        "yes",
        "oui",
        "y",
    }


# ============================================================================
# VALIDATION DES LIGNES
# ============================================================================

def validate_rows(
    rows: list[dict],
    corpus_sources: set[str],
    global_sources: set[str],
    train_sources: set[str],
) -> list[dict]:

    normalized_sources = [
        normalize(
            row.get(
                "source",
                "",
            )
        )
        for row in rows
    ]

    source_counts = Counter(
        source
        for source in normalized_sources
        if source
    )

    for row in rows:

        reasons: list[str] = []

        source = normalize(
            row.get(
                "source",
                "",
            )
        )

        reference = (
            row.get(
                "reference_fr",
                "",
            )
            or ""
        ).strip()

        source_origin = (
            row.get(
                "source_origin",
                "",
            )
            or ""
        ).strip()

        reference_origin = (
            row.get(
                "reference_origin",
                "",
            )
            or ""
        ).strip()

        human_validated = (
            normalize_boolean(
                row.get(
                    "human_validated",
                    "0",
                )
            )
        )

        validator = (
            row.get(
                "validator",
                "",
            )
            or ""
        ).strip()

        collection_date = (
            row.get(
                "collection_date",
                "",
            )
            or ""
        ).strip()

        # --------------------------------------------------------------------
        # Vérifications fondamentales
        # --------------------------------------------------------------------

        if not source:

            reasons.append(
                "source_missing"
            )

        if (
            source
            and not is_single_word(source)
        ):

            reasons.append(
                "not_single_word"
            )

        if not reference:

            reasons.append(
                "reference_missing"
            )

        if not source_origin:

            reasons.append(
                "source_origin_missing"
            )

        if not reference_origin:

            reasons.append(
                "reference_origin_missing"
            )

        # --------------------------------------------------------------------
        # Contrôle anti-fuite
        # --------------------------------------------------------------------

        in_global = (
            bool(source)
            and source in global_sources
        )

        in_train = (
            bool(source)
            and source in train_sources
        )

        in_corpus = (
            bool(source)
            and source in corpus_sources
        )

        if in_global:

            reasons.append(
                "exists_in_global_lexicon"
            )

        if in_train:

            reasons.append(
                "exists_in_train_v6_lexicon"
            )

        if in_corpus:

            reasons.append(
                "exists_in_frozen_corpus"
            )

        # --------------------------------------------------------------------
        # Doublons internes
        # --------------------------------------------------------------------

        if (
            source
            and source_counts[source] > 1
        ):

            reasons.append(
                "duplicate_in_new_single_word"
            )

        # --------------------------------------------------------------------
        # Validation humaine
        # --------------------------------------------------------------------

        if not human_validated:

            reasons.append(
                "human_validation_missing"
            )

        if (
            human_validated
            and not validator
        ):

            reasons.append(
                "validator_missing"
            )

        if (
            human_validated
            and not collection_date
        ):

            reasons.append(
                "collection_date_missing"
            )

        # --------------------------------------------------------------------
        # Colonnes d'audit
        # --------------------------------------------------------------------

        row[
            "known_in_global_lexicon"
        ] = (
            "1"
            if in_global
            else "0"
        )

        row[
            "known_in_train_v6_lexicon"
        ] = (
            "1"
            if in_train
            else "0"
        )

        row[
            "exists_in_frozen_corpus"
        ] = (
            "1"
            if in_corpus
            else "0"
        )

        row[
            "single_word_check"
        ] = (
            "1"
            if (
                source
                and is_single_word(source)
            )
            else "0"
        )

        # --------------------------------------------------------------------
        # Statut
        # --------------------------------------------------------------------

        if not source:

            row[
                "validation_status"
            ] = "pending"

        elif reasons:

            row[
                "validation_status"
            ] = "rejected"

        else:

            row[
                "validation_status"
            ] = "accepted"

        row[
            "rejection_reasons"
        ] = " | ".join(
            sorted(
                set(reasons)
            )
        )

    return rows


# ============================================================================
# PROGRAMME PRINCIPAL
# ============================================================================

def main() -> None:

    print("=" * 78)
    print(
        "KÉLOU — VALIDATION "
        "NEW_SINGLE_WORD"
    )
    print("=" * 78)

    if not WORK_FILE.exists():

        raise FileNotFoundError(
            f"Fichier absent : "
            f"{WORK_FILE}"
        )

    print()
    print(
        "Chargement des ressources..."
    )

    # ------------------------------------------------------------------------
    # Snapshot véritablement gelé
    # ------------------------------------------------------------------------

    corpus_sources = (
        load_frozen_corpus_sources()
    )

    global_sources = (
        load_csv_sources(
            GLOBAL_LEXICON
        )
    )

    train_sources = (
        load_csv_sources(
            TRAIN_V6_LEXICON
        )
    )

    print(
        f"Corpus gelé      : "
        f"{len(corpus_sources)}"
    )

    print(
        "SHA corpus gelé  : "
        f"{FROZEN_CORPUS_EXPECTED_SHA256}"
    )

    print(
        f"Lexique global   : "
        f"{len(global_sources)}"
    )

    print(
        f"Lexique TRAIN-V6 : "
        f"{len(train_sources)}"
    )

    # ------------------------------------------------------------------------
    # Lecture du benchmark
    # ------------------------------------------------------------------------

    with WORK_FILE.open(
        encoding="utf-8",
        newline="",
    ) as f:

        reader = csv.DictReader(f)

        fieldnames = (
            reader.fieldnames
        )

        rows = list(reader)

    if not fieldnames:

        raise RuntimeError(
            "En-tête CSV absent."
        )

    # ------------------------------------------------------------------------
    # Validation
    # ------------------------------------------------------------------------

    rows = validate_rows(
        rows,
        corpus_sources,
        global_sources,
        train_sources,
    )

    # ------------------------------------------------------------------------
    # Sauvegarde
    # ------------------------------------------------------------------------

    with WORK_FILE.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as f:

        writer = csv.DictWriter(
            f,
            fieldnames=fieldnames,
        )

        writer.writeheader()
        writer.writerows(rows)

    # ------------------------------------------------------------------------
    # Statistiques
    # ------------------------------------------------------------------------

    statuses = Counter(
        row.get(
            "validation_status",
            "",
        )
        for row in rows
    )

    accepted = statuses[
        "accepted"
    ]

    rejected = statuses[
        "rejected"
    ]

    pending = statuses[
        "pending"
    ]

    print()
    print("=" * 78)
    print(
        "RÉSULTAT DE LA VALIDATION"
    )
    print("=" * 78)

    print(
        f"Total      : {len(rows)}"
    )

    print(
        f"Acceptées  : {accepted}"
    )

    print(
        f"Rejetées   : {rejected}"
    )

    print(
        f"En attente : {pending}"
    )

    print()

    # ------------------------------------------------------------------------
    # Rejets
    # ------------------------------------------------------------------------

    if rejected:

        print(
            "ENTRÉES REJETÉES"
        )

        print("-" * 78)

        for row in rows:

            if (
                row.get(
                    "validation_status"
                )
                != "rejected"
            ):
                continue

            print(
                row.get(
                    "evaluation_id",
                    "",
                ),
                "|",
                row.get(
                    "source",
                    "",
                ),
                "|",
                row.get(
                    "rejection_reasons",
                    "",
                ),
            )

        print()

    print(
        "Fichier mis à jour :"
    )

    print(
        WORK_FILE.resolve()
    )

    print()

    print(
        "Snapshot scientifique :"
    )

    print(
        FROZEN_CORPUS_FILE.resolve()
    )

    print(
        "SHA256 : "
        f"{FROZEN_CORPUS_EXPECTED_SHA256}"
    )

    print()
    print("=" * 78)


if __name__ == "__main__":
    main()