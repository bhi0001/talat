from __future__ import annotations

import csv
import hashlib
import shutil
from datetime import datetime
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

AUDIT_FILE = (
    CAMPAIGN_DIR
    / "new_single_word_cleaning_audit.csv"
)

BACKUP_DIR = (
    CAMPAIGN_DIR
    / "backups"
)


# ============================================================================
# VALEURS CANONIQUES DE PROVENANCE
# ============================================================================

CANONICAL_SOURCE_ORIGIN = (
    "Arabe tchadien — usage lexical courant"
)

CANONICAL_REFERENCE_ORIGIN = (
    "Traduction française établie à partir "
    "du sens en arabe tchadien"
)


# ============================================================================
# CORRECTIONS FRANÇAISES CERTAINES
# ============================================================================
#
# IMPORTANT :
# - aucune source arabe tchadienne n'est modifiée ;
# - seules les références explicitement identifiées sont corrigées ;
# - les autres références restent intactes.
#

REFERENCE_CORRECTIONS = {
    "NSW-0009": "Il a fui",
    "NSW-0010": "Elle s'est endormie",
    "NSW-0011": "Elle a fui",
    "NSW-0014": "pénis",
    "NSW-0021": "ma grand-mère",
    "NSW-0025": "il l'a trouvé",
    "NSW-0026": "avant-hier",
    "NSW-0028": "lapin",
    "NSW-0037": "j'ai compris",
}


# ============================================================================
# OUTILS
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


def clean_text(value: str) -> str:
    return " ".join(
        (value or "").strip().split()
    )


def add_audit(
    audit_rows: list[dict],
    evaluation_id: str,
    field: str,
    before: str,
    after: str,
    reason: str,
) -> None:

    if before == after:
        return

    audit_rows.append(
        {
            "evaluation_id": evaluation_id,
            "field": field,
            "before": before,
            "after": after,
            "reason": reason,
        }
    )


# ============================================================================
# PROGRAMME PRINCIPAL
# ============================================================================

def main() -> None:

    print("=" * 78)
    print(
        "KÉLOU — NETTOYAGE CONTRÔLÉ "
        "NEW_SINGLE_WORD"
    )
    print("=" * 78)

    if not WORK_FILE.exists():
        raise FileNotFoundError(
            f"Fichier absent : {WORK_FILE}"
        )

    # ------------------------------------------------------------------------
    # Empreinte avant modification
    # ------------------------------------------------------------------------

    sha_before = sha256_file(
        WORK_FILE
    )

    print()
    print(
        f"SHA256 avant : {sha_before}"
    )

    # ------------------------------------------------------------------------
    # Sauvegarde horodatée
    # ------------------------------------------------------------------------

    BACKUP_DIR.mkdir(
        parents=True,
        exist_ok=True,
    )

    timestamp = datetime.now().strftime(
        "%Y%m%d_%H%M%S"
    )

    backup_file = (
        BACKUP_DIR
        / (
            "new_single_word_validation_work"
            f"_before_cleaning_{timestamp}.csv"
        )
    )

    shutil.copy2(
        WORK_FILE,
        backup_file,
    )

    print(
        f"Sauvegarde    : {backup_file}"
    )

    # ------------------------------------------------------------------------
    # Lecture
    # ------------------------------------------------------------------------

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

    required_fields = {
        "evaluation_id",
        "source",
        "reference_fr",
        "source_origin",
        "reference_origin",
    }

    missing = (
        required_fields
        - set(fieldnames)
    )

    if missing:
        raise RuntimeError(
            "Colonnes obligatoires absentes : "
            + ", ".join(sorted(missing))
        )

    audit_rows: list[dict] = []

    sources_before = {
        row.get("evaluation_id", ""):
        row.get("source", "")
        for row in rows
    }

    # ------------------------------------------------------------------------
    # Nettoyage
    # ------------------------------------------------------------------------

    for row in rows:

        evaluation_id = clean_text(
            row.get(
                "evaluation_id",
                "",
            )
        )

        source = clean_text(
            row.get(
                "source",
                "",
            )
        )

        # Ne pas toucher aux lignes encore vides.
        if not source:
            continue

        # --------------------------------------------------------------------
        # Provenance source
        # --------------------------------------------------------------------

        old_source_origin = (
            row.get(
                "source_origin",
                "",
            )
            or ""
        )

        if (
            old_source_origin
            != CANONICAL_SOURCE_ORIGIN
        ):

            add_audit(
                audit_rows,
                evaluation_id,
                "source_origin",
                old_source_origin,
                CANONICAL_SOURCE_ORIGIN,
                "normalisation_provenance",
            )

            row[
                "source_origin"
            ] = CANONICAL_SOURCE_ORIGIN

        # --------------------------------------------------------------------
        # Provenance référence
        # --------------------------------------------------------------------

        old_reference_origin = (
            row.get(
                "reference_origin",
                "",
            )
            or ""
        )

        if (
            old_reference_origin
            != CANONICAL_REFERENCE_ORIGIN
        ):

            add_audit(
                audit_rows,
                evaluation_id,
                "reference_origin",
                old_reference_origin,
                CANONICAL_REFERENCE_ORIGIN,
                "normalisation_provenance",
            )

            row[
                "reference_origin"
            ] = CANONICAL_REFERENCE_ORIGIN

        # --------------------------------------------------------------------
        # Correction française explicitement autorisée
        # --------------------------------------------------------------------

        if (
            evaluation_id
            in REFERENCE_CORRECTIONS
        ):

            old_reference = (
                row.get(
                    "reference_fr",
                    "",
                )
                or ""
            )

            new_reference = (
                REFERENCE_CORRECTIONS[
                    evaluation_id
                ]
            )

            if (
                old_reference
                != new_reference
            ):

                add_audit(
                    audit_rows,
                    evaluation_id,
                    "reference_fr",
                    old_reference,
                    new_reference,
                    "correction_linguistique_francaise",
                )

                row[
                    "reference_fr"
                ] = new_reference

    # ------------------------------------------------------------------------
    # Vérification critique :
    # aucune source ne doit avoir changé.
    # ------------------------------------------------------------------------

    for row in rows:

        evaluation_id = (
            row.get(
                "evaluation_id",
                ""
            )
        )

        before = sources_before.get(
            evaluation_id,
            "",
        )

        after = row.get(
            "source",
            "",
        )

        if before != after:

            raise RuntimeError(
                "ERREUR : une source arabe tchadienne "
                "a été modifiée.\n"
                f"ID     : {evaluation_id}\n"
                f"Avant  : {before}\n"
                f"Après  : {after}\n"
                "Nettoyage annulé."
            )

    # ------------------------------------------------------------------------
    # Écriture du fichier nettoyé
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
    # Journal d'audit
    # ------------------------------------------------------------------------

    audit_fieldnames = [
        "evaluation_id",
        "field",
        "before",
        "after",
        "reason",
    ]

    with AUDIT_FILE.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as f:

        writer = csv.DictWriter(
            f,
            fieldnames=audit_fieldnames,
        )

        writer.writeheader()
        writer.writerows(
            audit_rows
        )

    # ------------------------------------------------------------------------
    # Empreinte après modification
    # ------------------------------------------------------------------------

    sha_after = sha256_file(
        WORK_FILE
    )

    print()
    print(
        f"Modifications : {len(audit_rows)}"
    )

    print(
        f"SHA256 après : {sha_after}"
    )

    print()
    print(
        "Journal audit :"
    )
    print(
        AUDIT_FILE.resolve()
    )

    print()
    print(
        "Sauvegarde originale :"
    )
    print(
        backup_file.resolve()
    )

    print()

    if audit_rows:

        print("MODIFICATIONS")
        print("-" * 78)

        for item in audit_rows:

            print(
                f"{item['evaluation_id']} | "
                f"{item['field']}"
            )

            print(
                f"  Avant : "
                f"{item['before']}"
            )

            print(
                f"  Après : "
                f"{item['after']}"
            )

    else:

        print(
            "Aucune modification nécessaire."
        )

    print()
    print("=" * 78)
    print(
        "Nettoyage terminé."
    )
    print(
        "Relancez maintenant le validateur."
    )
    print("=" * 78)


if __name__ == "__main__":
    main()