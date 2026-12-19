from __future__ import annotations

import argparse
import csv
from datetime import date
from pathlib import Path


PROJECT_ROOT = (
    Path(__file__)
    .resolve()
    .parent
    .parent
)

CAMPAIGN_DIR = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "hybrid_independent_campaign_01"
)

DEFAULT_INPUT = (
    CAMPAIGN_DIR
    / "known_lexicon_validation_work.csv"
)


def parse_args():

    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — validation humaine interactive "
            "des candidats known_lexicon."
        )
    )

    parser.add_argument(
        "--input",
        type=Path,
        default=DEFAULT_INPUT,
    )

    parser.add_argument(
        "--validator",
        type=str,
        default="BIH",
    )

    parser.add_argument(
        "--limit",
        type=int,
        default=20,
        help=(
            "Nombre maximal de nouvelles entrées "
            "à examiner pendant cette session. "
            "0 = aucune limite."
        ),
    )

    return parser.parse_args()


def load_rows(
    path: Path,
) -> list[dict[str, str]]:

    if not path.is_file():

        raise FileNotFoundError(
            f"Fichier introuvable : {path}"
        )

    with path.open(
        encoding="utf-8",
        newline="",
    ) as handle:

        rows = list(
            csv.DictReader(handle)
        )

    if not rows:

        raise RuntimeError(
            "Le fichier ne contient aucune entrée."
        )

    return rows


def save_rows(
    path: Path,
    rows: list[dict[str, str]],
) -> None:

    temporary_path = (
        path.with_suffix(
            path.suffix + ".tmp"
        )
    )

    with temporary_path.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as handle:

        writer = csv.DictWriter(
            handle,
            fieldnames=list(
                rows[0].keys()
            ),
        )

        writer.writeheader()
        writer.writerows(rows)

    temporary_path.replace(
        path
    )


def is_already_reviewed(
    row: dict[str, str],
) -> bool:

    return (
        row.get(
            "decision",
            "",
        ).strip().lower()
        in {
            "accept",
            "correct",
            "reject",
        }
    )


def main():

    args = parse_args()

    input_path = (
        args.input.resolve()
    )

    validator = (
        args.validator.strip()
        or "BIH"
    )

    rows = load_rows(
        input_path
    )

    total = len(rows)

    already_reviewed = sum(
        is_already_reviewed(row)
        for row in rows
    )

    print("=" * 78)
    print(
        "KÉLOU — VALIDATION HUMAINE "
        "KNOWN_LEXICON"
    )
    print("=" * 78)

    print()
    print(
        "Fichier     :",
        input_path,
    )

    print(
        "Validateur  :",
        validator,
    )

    print(
        "Total       :",
        total,
    )

    print(
        "Déjà revues :",
        already_reviewed,
    )

    print()
    print(
        "Commandes :"
    )

    print(
        "  a = accepter la traduction proposée"
    )

    print(
        "  c = corriger la traduction"
    )

    print(
        "  r = rejeter l'entrée"
    )

    print(
        "  s = passer temporairement"
    )

    print(
        "  q = quitter proprement"
    )

    print()

    reviewed_this_session = 0

    for index, row in enumerate(
        rows,
        start=1,
    ):

        if is_already_reviewed(
            row
        ):
            continue

        if (
            args.limit > 0
            and reviewed_this_session
            >= args.limit
        ):
            break

        print("=" * 78)

        print(
            f"[{index}/{total}] "
            f"{row['evaluation_id']}"
        )

        print()
        print(
            "Source :",
            row.get(
                "source",
                "",
            ),
        )

        print(
            "Proposition lexique :",
            row.get(
                "lexicon_fr_candidate",
                "",
            ),
        )

        print(
            "Occurrences :",
            row.get(
                "occurrences",
                "",
            ),
        )

        print(
            "Qualité :",
            row.get(
                "avg_quality",
                "",
            ),
        )

        print(
            "Domaine :",
            row.get(
                "domains",
                "",
            ),
        )

        audit_status = row.get(
            "automatic_audit_status",
            "",
        )

        audit_reasons = row.get(
            "automatic_audit_reasons",
            "",
        )

        if audit_status:

            print(
                "Audit automatique :",
                audit_status,
            )

        if audit_reasons:

            print(
                "⚠ Raisons :",
                audit_reasons,
            )

        print()

        interrupted = False

        while True:

            try:
                choice = input(
                    "Décision [a/c/r/s/q] : "
                ).strip().lower()

            except KeyboardInterrupt:

                print()
                print(
                    "Interruption demandée : "
                    "sauvegarde avant fermeture."
                )

                save_rows(
                    input_path,
                    rows,
                )

                interrupted = True
                choice = "q"
                break

            if choice in {
                "a",
                "c",
                "r",
                "s",
                "q",
            }:
                break

            print(
                "Choix invalide."
            )

        if choice == "q":

            save_rows(
                input_path,
                rows,
            )

            print()

            if interrupted:
                print(
                    "Session interrompue proprement "
                    "et sauvegardée."
                )
            else:
                print(
                    "Session arrêtée proprement."
                )

            break

        if choice == "s":

            print(
                "Entrée ignorée pour cette session."
            )

            print()

            continue

        if (
            choice == "a"
            and audit_status == "review_priority"
        ):

            print(
                "Acceptation directe interdite : "
                "cette entrée nécessite une vérification."
            )

            print(
                "Utilisez c = corriger, "
                "r = rejeter ou s = passer."
            )

            print()

            continue

        if choice == "a":

            proposed = (
                row.get(
                    "lexicon_fr_candidate",
                    "",
                )
                .strip()
            )

            if not proposed:

                print(
                    "Impossible d'accepter : "
                    "traduction proposée vide."
                )

                continue

            row[
                "reference_fr_verified"
            ] = proposed

            row[
                "decision"
            ] = "accept"

        elif choice == "c":

            corrected = ""

            while True:

                try:
                    corrected = input(
                        "Traduction française vérifiée : "
                    ).strip()

                except KeyboardInterrupt:

                    print()
                    print(
                        "Correction annulée. "
                        "L'entrée reste non validée."
                    )

                    corrected = ""
                    break

                if not corrected:

                    print(
                        "La traduction ne peut pas être vide."
                    )

                    continue

                if len(corrected) <= 1:

                    try:
                        confirm = input(
                            "Confirmer la traduction très courte "
                            f"'{corrected}' ? [o/N] : "
                        ).strip().lower()

                    except KeyboardInterrupt:

                        print()
                        print(
                            "Confirmation annulée."
                        )

                        corrected = ""
                        break

                    if confirm not in {
                        "o",
                        "oui",
                        "y",
                        "yes",
                    }:
                        print(
                            "Correction non enregistrée. "
                            "Saisissez une autre traduction."
                        )
                        continue

                break

            if not corrected:
                continue

            row[
                "reference_fr_verified"
            ] = corrected

            row[
                "decision"
            ] = "correct"

        elif choice == "r":

            row[
                "reference_fr_verified"
            ] = ""

            row[
                "decision"
            ] = "reject"

            try:
                reason = input(
                    "Motif du rejet "
                    "(optionnel) : "
                ).strip()

            except KeyboardInterrupt:

                print()
                print(
                    "Saisie du motif interrompue : "
                    "rejet conservé sans motif."
                )

                reason = ""

            if reason:

                previous_notes = (
                    row.get(
                        "notes",
                        "",
                    )
                    .strip()
                )

                row[
                    "notes"
                ] = (
                    (
                        previous_notes
                        + " | "
                    )
                    if previous_notes
                    else ""
                ) + (
                    "human_rejection: "
                    + reason
                )

        row[
            "validator"
        ] = validator

        row[
            "validation_date"
        ] = date.today().isoformat()

        reviewed_this_session += 1

        # Sauvegarde après CHAQUE décision.
        save_rows(
            input_path,
            rows,
        )

        print(
            "✓ Décision enregistrée."
        )

        print()

    accepted = sum(
        row.get(
            "decision",
            "",
        ).strip().lower()
        == "accept"
        for row in rows
    )

    corrected = sum(
        row.get(
            "decision",
            "",
        ).strip().lower()
        == "correct"
        for row in rows
    )

    rejected = sum(
        row.get(
            "decision",
            "",
        ).strip().lower()
        == "reject"
        for row in rows
    )

    remaining = (
        total
        - accepted
        - corrected
        - rejected
    )

    print()
    print("=" * 78)
    print(
        "ÉTAT DE LA VALIDATION"
    )
    print("=" * 78)

    print(
        "Acceptées directement :",
        accepted,
    )

    print(
        "Corrigées              :",
        corrected,
    )

    print(
        "Rejetées               :",
        rejected,
    )

    print(
        "Restantes              :",
        remaining,
    )

    print(
        "Traitées cette session :",
        reviewed_this_session,
    )

    print()
    print(
        "Fichier sauvegardé :",
        input_path,
    )

    print("=" * 78)


if __name__ == "__main__":
    main()