import csv
from pathlib import Path


ROOT = Path(__file__).resolve().parents[1]

path = (
    ROOT
    / "training"
    / "output"
    / "hybrid_independent_campaign_01"
    / "new_single_word_validation_work.csv"
)


with path.open(
    encoding="utf-8",
    newline="",
) as f:
    reader = csv.DictReader(f)
    fieldnames = reader.fieldnames
    rows = list(reader)


target = next(
    (
        row
        for row in rows
        if row.get("evaluation_id") == "NSW-0003"
    ),
    None,
)


if target is None:
    raise RuntimeError(
        "NSW-0003 introuvable."
    )


print("=" * 78)
print("KÉLOU — CORRECTION PROVENANCE NSW-0003")
print("=" * 78)

print(f"Source              : {target['source']}")
print(f"Référence française : {target['reference_fr']}")
print(f"Origine actuelle    : {target['source_origin']}")
print(f"Référence actuelle  : {target['reference_origin']}")
print()


source_origin = input(
    "Origine RÉELLE de la source : "
).strip()

reference_origin = input(
    "Origine RÉELLE de la référence FR : "
).strip()


if not source_origin:
    raise RuntimeError(
        "Origine de la source obligatoire."
    )

if not reference_origin:
    raise RuntimeError(
        "Origine de la référence FR obligatoire."
    )


print()
print("Nouvelle traçabilité")
print("-" * 78)
print(f"source_origin    : {source_origin}")
print(f"reference_origin : {reference_origin}")
print()


confirm = input(
    "Confirmer ? [o/N] : "
).strip().lower()


if confirm not in {
    "o",
    "oui",
    "y",
    "yes",
}:
    print("Modification annulée.")
    raise SystemExit(0)


target["source_origin"] = source_origin
target["reference_origin"] = reference_origin


old_note = (
    target.get("notes", "")
    or ""
).strip()

audit_note = (
    "Provenance précisée après contrôle "
    "méthodologique; traduction inchangée."
)

target["notes"] = (
    f"{old_note} | {audit_note}"
    if old_note
    else audit_note
)


with path.open(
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


print()
print("✓ NSW-0003 mise à jour.")
print(f"Fichier : {path.resolve()}")