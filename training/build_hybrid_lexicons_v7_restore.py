from __future__ import annotations

import csv
import json
from collections import defaultdict, Counter
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent

INPUT = (
    Path.home()
    / "Téléchargements"
    / "kÉlou-20261015-093319_train.csv"
)

OUTPUT = (
    ROOT
    / "training"
    / "output"
    / "kelou_hybrid_v7_restore_reconstitue"
)


def normalize(text):
    return " ".join(
        (text or "").strip().casefold().split()
    )


def main():

    if not INPUT.is_file():
        raise FileNotFoundError(INPUT)

    groups = defaultdict(list)

    with INPUT.open(
        encoding="utf-8-sig",
        newline=""
    ) as f:

        reader = csv.DictReader(
            f,
            delimiter=";"
        )

        for row in reader:

            source = normalize(
                row.get("ar_td_latin")
            )

            target = normalize(
                row.get("fr")
            )

            if not source or not target:
                continue

            length = len(source.split())

            if 1 <= length <= 4:
                groups[source].append(row)

    accepted = []

    for source, rows in sorted(groups.items()):

        targets = {
            normalize(row.get("fr"))
            for row in rows
            if normalize(row.get("fr"))
        }

        if len(targets) != 1:
            continue

        valid = True
        scores = []

        for row in rows:

            register = normalize(
                row.get("register")
            )

            if "synth" in register:
                valid = False
                break

            value = str(
                row.get("quality_score") or ""
            ).strip()

            try:
                score = float(value)
            except ValueError:
                valid = False
                break

            if not 80 <= score <= 100:
                valid = False
                break

            scores.append(score)

        if not valid:
            continue

        accepted.append({
            "source": source,
            "fr": next(iter(targets)),
            "word_count": len(source.split()),
            "occurrences": len(rows),
            "avg_quality": round(
                sum(scores) / len(scores),
                2
            ),
            "validation_status": "automatic_candidate",
        })

    # Sécurité : ne pas écraser une campagne existante.
    if OUTPUT.exists():
        raise FileExistsError(
            f"Répertoire déjà présent : {OUTPUT}. "
            "Aucun fichier n'a été écrasé."
        )

    OUTPUT.mkdir(parents=True)

    counts = {}

    fields = [
        "source",
        "fr",
        "word_count",
        "occurrences",
        "avg_quality",
        "validation_status",
    ]

    for maximum in range(1, 5):

        selected = [
            row
            for row in accepted
            if row["word_count"] <= maximum
        ]

        path = OUTPUT / f"lexicon_h{maximum}.csv"

        with path.open(
            "w",
            encoding="utf-8",
            newline=""
        ) as f:

            writer = csv.DictWriter(
                f,
                fieldnames=fields
            )

            writer.writeheader()
            writer.writerows(selected)

        counts[f"H{maximum}"] = len(selected)

        print(
            f"H{maximum} : {len(selected)} "
            f"entrées -> {path}"
        )

    metadata = {
        "dataset": "KÉLOU-V7",
        "dataset_version_id": 7,
        "source_split": "train",
        "source_file": INPUT.name,
        "created_at_utc": datetime.now(
            timezone.utc
        ).isoformat(),
        "quality_threshold": 80,
        "synthetic_excluded": True,
        "ambiguous_sources_excluded": True,
        "validation_status": "automatic_candidates",
        "counts": counts,
    }

    with (OUTPUT / "metadata.json").open(
        "w",
        encoding="utf-8"
    ) as f:
        json.dump(
            metadata,
            f,
            ensure_ascii=False,
            indent=2
        )

    print("\nConstruction terminée.")
    print("Aucun fichier historique modifié.")


if __name__ == "__main__":
    main()
