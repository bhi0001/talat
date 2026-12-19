import argparse
import csv
import sqlite3
from collections import defaultdict
from pathlib import Path

from training.dataset import DEFAULT_DB_PATH, normalize_text


def load_entries(
    dataset_version_id: int,
    database_path: Path,
):
    database_path = Path(database_path)

    if not database_path.exists():
        raise FileNotFoundError(
            f"Base SQLite introuvable : {database_path}"
        )

    connection = sqlite3.connect(str(database_path))
    connection.row_factory = sqlite3.Row

    try:
        rows = connection.execute(
            """
            SELECT
                dse.id AS split_entry_id,
                dse.corpus_entry_id,
                dse.split,
                ce.ar_td_latin,
                ce.fr
            FROM dataset_split_entries AS dse
            INNER JOIN corpus_entries AS ce
                ON ce.id = dse.corpus_entry_id
            WHERE dse.dataset_version_id = ?
            ORDER BY
                ce.ar_td_latin ASC,
                ce.fr ASC,
                dse.id ASC
            """,
            (dataset_version_id,),
        ).fetchall()
    finally:
        connection.close()

    entries = []

    for row in rows:
        entries.append(
            {
                "split_entry_id": int(row["split_entry_id"]),
                "corpus_entry_id": int(row["corpus_entry_id"]),
                "split": str(row["split"]),
                "source": normalize_text(row["ar_td_latin"]),
                "target": normalize_text(row["fr"]),
            }
        )

    return entries


def find_conflicts(entries):
    groups = defaultdict(list)

    for entry in entries:
        groups[entry["source"]].append(entry)

    conflicts = {}

    for source, values in groups.items():
        translations = {
            value["target"]
            for value in values
            if value["target"]
        }

        if len(translations) > 1:
            conflicts[source] = values

    return conflicts


def detect_cross_split(values):
    splits = {
        value["split"]
        for value in values
    }

    return len(splits) > 1


def main():
    parser = argparse.ArgumentParser(
        description=(
            "Génère le fichier CSV de révision "
            "des sources multi-traductions KÉLOU."
        )
    )

    parser.add_argument(
        "--dataset-version-id",
        type=int,
        required=True,
    )

    parser.add_argument(
        "--db-path",
        type=Path,
        default=DEFAULT_DB_PATH,
    )

    parser.add_argument(
        "--output",
        type=Path,
        default=Path(
            "training/output/"
            "dataset_v2_conflicts_review.csv"
        ),
    )

    args = parser.parse_args()

    entries = load_entries(
        dataset_version_id=args.dataset_version_id,
        database_path=args.db_path,
    )

    conflicts = find_conflicts(entries)

    args.output.parent.mkdir(
        parents=True,
        exist_ok=True,
    )

    fieldnames = [
        "group_id",
        "source",
        "corpus_entry_id",
        "split_entry_id",
        "split",
        "traduction_fr",
        "nombre_variantes",
        "cross_split",
        "decision",
        "traduction_corrigee",
        "commentaire",
    ]

    row_count = 0
    cross_split_groups = 0

    with args.output.open(
        "w",
        encoding="utf-8-sig",
        newline="",
    ) as csv_file:

        writer = csv.DictWriter(
            csv_file,
            fieldnames=fieldnames,
        )

        writer.writeheader()

        for group_id, source in enumerate(
            sorted(conflicts.keys()),
            start=1,
        ):
            values = conflicts[source]

            variants = {
                value["target"]
                for value in values
            }

            cross_split = detect_cross_split(values)

            if cross_split:
                cross_split_groups += 1

            for value in values:
                writer.writerow(
                    {
                        "group_id": group_id,
                        "source": source,
                        "corpus_entry_id":
                            value["corpus_entry_id"],
                        "split_entry_id":
                            value["split_entry_id"],
                        "split":
                            value["split"],
                        "traduction_fr":
                            value["target"],
                        "nombre_variantes":
                            len(variants),
                        "cross_split":
                            "oui"
                            if cross_split
                            else "non",
                        "decision": "",
                        "traduction_corrigee": "",
                        "commentaire": "",
                    }
                )

                row_count += 1

    print("=" * 72)
    print("KÉLOU — FICHIER DE RÉVISION DES CONFLITS")
    print("=" * 72)

    print(
        f"Dataset version          : "
        f"{args.dataset_version_id}"
    )

    print(
        f"Entrées analysées        : "
        f"{len(entries)}"
    )

    print(
        f"Sources multi-traductions: "
        f"{len(conflicts)}"
    )

    print(
        f"Groupes cross-split      : "
        f"{cross_split_groups}"
    )

    print(
        f"Lignes CSV générées      : "
        f"{row_count}"
    )

    print(
        f"Fichier                  : "
        f"{args.output}"
    )

    print("=" * 72)

    print()
    print("Valeurs autorisées pour la colonne decision :")
    print("  keep              : traduction correcte à conserver")
    print("  correct           : traduction nécessitant correction")
    print("  semantic_conflict : sens différent / ambiguïté réelle")
    print("  remove            : entrée à supprimer de V3")


if __name__ == "__main__":
    main()