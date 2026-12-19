from __future__ import annotations

import csv
import hashlib
import re
from datetime import date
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
# VALEURS PAR DÉFAUT
# ============================================================================

DEFAULT_SOURCE_ORIGIN = (
    "Arabe tchadien — usage lexical courant"
)

DEFAULT_REFERENCE_ORIGIN = (
    "Traduction française établie à partir "
    "du sens en arabe tchadien"
)

DEFAULT_VALIDATOR = "BIH"


# ============================================================================
# NORMALISATION
# ============================================================================

def normalize(text: str) -> str:
    return " ".join(
        (text or "").strip().lower().split()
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
) -> str:

    for name in names:
        value = row.get(name)

        if value not in (None, ""):
            return str(value).strip()

    return ""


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


def save_rows(
    rows: list[dict],
    fieldnames: list[str],
) -> None:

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
            "Collecte interrompue."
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
# VALIDATION DU MOT
# ============================================================================

def is_single_word(text: str) -> bool:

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


# ============================================================================
# SAISIE
# ============================================================================

def ask_required(
    label: str,
    default: str | None = None,
) -> str | None:

    while True:

        if default:
            value = input(
                f"{label} [{default}] : "
            ).strip()

        else:
            value = input(
                f"{label} : "
            ).strip()

        if value.lower() == "q":
            return None

        if not value and default:
            return default

        if value:
            return value

        print(
            "✗ Cette information est obligatoire."
        )


def quit_and_save(
    rows: list[dict],
    fieldnames: list[str],
) -> None:

    save_rows(
        rows,
        fieldnames,
    )

    print()
    print("✓ Sauvegarde effectuée.")


# ============================================================================
# PROGRAMME PRINCIPAL
# ============================================================================

def main() -> None:

    print("=" * 78)
    print(
        "KÉLOU — COLLECTE INTERACTIVE "
        "NEW_SINGLE_WORD"
    )
    print("=" * 78)

    # ------------------------------------------------------------------------
    # Ressources scientifiques gelées
    # ------------------------------------------------------------------------

    corpus_sources = (
        load_frozen_corpus_sources()
    )

    global_sources = load_csv_sources(
        GLOBAL_LEXICON
    )

    train_sources = load_csv_sources(
        TRAIN_V6_LEXICON
    )

    # ------------------------------------------------------------------------
    # Fichier de travail
    # ------------------------------------------------------------------------

    if not WORK_FILE.exists():
        raise FileNotFoundError(
            "Fichier de travail absent : "
            f"{WORK_FILE}"
        )

    with WORK_FILE.open(
        encoding="utf-8",
        newline="",
    ) as f:

        reader = csv.DictReader(f)

        fieldnames = reader.fieldnames

        rows = list(reader)

    if not fieldnames:
        raise RuntimeError(
            "En-tête CSV absent."
        )

    # ------------------------------------------------------------------------
    # Sources déjà collectées
    # ------------------------------------------------------------------------

    existing_work_sources = {
        normalize(
            row.get(
                "source",
                "",
            )
        )
        for row in rows
        if normalize(
            row.get(
                "source",
                "",
            )
        )
    }

    filled = len(
        existing_work_sources
    )

    free = sum(
        1
        for row in rows
        if not normalize(
            row.get(
                "source",
                "",
            )
        )
    )

    # ------------------------------------------------------------------------
    # Informations
    # ------------------------------------------------------------------------

    print(
        f"Corpus gelé         : "
        f"{len(corpus_sources)}"
    )

    print(
        "SHA corpus gelé     : "
        f"{FROZEN_CORPUS_EXPECTED_SHA256}"
    )

    print(
        f"Lexique global      : "
        f"{len(global_sources)}"
    )

    print(
        f"Lexique TRAIN-V6    : "
        f"{len(train_sources)}"
    )

    print(
        f"Déjà renseignées    : "
        f"{filled}"
    )

    print(
        f"Emplacements libres : "
        f"{free}"
    )

    print()

    print("Commandes :")
    print(
        "  Entrée = accepter une valeur "
        "par défaut"
    )
    print("  o      = confirmer une paire")
    print("  n      = recommencer la paire")
    print("  q      = quitter proprement")

    print()

    # ------------------------------------------------------------------------
    # Collecte
    # ------------------------------------------------------------------------

    for row in rows:

        if normalize(
            row.get(
                "source",
                "",
            )
        ):
            continue

        evaluation_id = row[
            "evaluation_id"
        ]

        while True:

            print("-" * 78)
            print(evaluation_id)

            source_raw = input(
                "Source : "
            ).strip()

            if source_raw.lower() == "q":

                quit_and_save(
                    rows,
                    fieldnames,
                )

                return

            source = normalize(
                source_raw
            )

            reasons: list[str] = []

            if not source:

                reasons.append(
                    "source vide"
                )

            elif not is_single_word(
                source
            ):

                reasons.append(
                    "la source n'est pas "
                    "un mot unique valide"
                )

            # ----------------------------------------------------------------
            # Anti-fuite
            # ----------------------------------------------------------------

            if source in corpus_sources:

                reasons.append(
                    "déjà présent dans "
                    "le corpus gelé"
                )

            if source in global_sources:

                reasons.append(
                    "déjà présent dans "
                    "le lexique global"
                )

            if source in train_sources:

                reasons.append(
                    "déjà présent dans "
                    "le lexique TRAIN-V6"
                )

            # ----------------------------------------------------------------
            # Anti-doublon interne
            # ----------------------------------------------------------------

            if (
                source
                in existing_work_sources
            ):

                reasons.append(
                    "déjà utilisé dans "
                    "NEW_SINGLE_WORD"
                )

            if reasons:

                print("✗ Refusé :")

                for reason in reasons:
                    print(
                        f"  - {reason}"
                    )

                print()
                continue

            # ----------------------------------------------------------------
            # Référence française
            # ----------------------------------------------------------------

            reference_fr = ask_required(
                "Référence française"
            )

            if reference_fr is None:

                quit_and_save(
                    rows,
                    fieldnames,
                )

                return

            # ----------------------------------------------------------------
            # Provenance source
            # ----------------------------------------------------------------

            source_origin = ask_required(
                "Origine de la source",
                DEFAULT_SOURCE_ORIGIN,
            )

            if source_origin is None:

                quit_and_save(
                    rows,
                    fieldnames,
                )

                return

            # ----------------------------------------------------------------
            # Provenance référence
            # ----------------------------------------------------------------

            reference_origin = ask_required(
                "Origine de la référence FR",
                DEFAULT_REFERENCE_ORIGIN,
            )

            if reference_origin is None:

                quit_and_save(
                    rows,
                    fieldnames,
                )

                return

            # ----------------------------------------------------------------
            # Résumé
            # ----------------------------------------------------------------

            print()
            print("Résumé :")

            print(
                f"  ID           : "
                f"{evaluation_id}"
            )

            print(
                f"  Source       : "
                f"{source_raw}"
            )

            print(
                f"  Français     : "
                f"{reference_fr}"
            )

            print(
                f"  Origine src. : "
                f"{source_origin}"
            )

            print(
                f"  Origine réf. : "
                f"{reference_origin}"
            )

            print()

            confirm = input(
                "Valider cette paire ? "
                "[o/n/q] : "
            ).strip().lower()

            if confirm == "q":

                quit_and_save(
                    rows,
                    fieldnames,
                )

                return

            if confirm not in {
                "o",
                "oui",
                "y",
                "yes",
            }:

                print(
                    "↻ Entrée non enregistrée. "
                    "Reprise du même ID."
                )

                print()
                continue

            # ----------------------------------------------------------------
            # Enregistrement
            # ----------------------------------------------------------------

            row["source"] = (
                source_raw.strip()
            )

            row["reference_fr"] = (
                reference_fr.strip()
            )

            row["category"] = (
                "new_single_word"
            )

            row["source_origin"] = (
                source_origin.strip()
            )

            row["reference_origin"] = (
                reference_origin.strip()
            )

            row["human_validated"] = "1"

            row["validator"] = (
                DEFAULT_VALIDATOR
            )

            row["collection_date"] = (
                date.today().isoformat()
            )

            row[
                "known_in_global_lexicon"
            ] = "0"

            row[
                "known_in_train_v6_lexicon"
            ] = "0"

            row[
                "exists_in_frozen_corpus"
            ] = "0"

            row[
                "single_word_check"
            ] = "1"

            row[
                "validation_status"
            ] = "accepted"

            row[
                "rejection_reasons"
            ] = ""

            existing_work_sources.add(
                source
            )

            save_rows(
                rows,
                fieldnames,
            )

            filled += 1
            free -= 1

            print()
            print(
                f"✓ {evaluation_id} enregistré."
            )

            print(
                f"  Progression : "
                f"{filled}/{len(rows)}"
            )

            print(
                f"  Restantes   : "
                f"{free}"
            )

            print()

            break

    # ------------------------------------------------------------------------
    # Fin
    # ------------------------------------------------------------------------

    print("=" * 78)
    print(
        "KÉLOU — COLLECTE TERMINÉE"
    )
    print("=" * 78)

    print(
        f"Entrées renseignées : "
        f"{len(rows)}"
    )

    print()
    print("Lancez maintenant :")

    print(
        "training/.venv/bin/python "
        "-m training.validate_new_single_word"
    )

    print("=" * 78)


if __name__ == "__main__":
    main()