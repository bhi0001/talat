import argparse
import sqlite3
from collections import Counter, defaultdict
from pathlib import Path

from training.dataset import (
    DEFAULT_DB_PATH,
    normalize_text,
    tokenize,
)


def get_entries(
    dataset_version_id: int,
    db_path: Path,
):
    db_path = Path(
        db_path
    )

    if not db_path.exists():
        raise FileNotFoundError(
            f"Base SQLite introuvable : {db_path}"
        )

    connection = sqlite3.connect(
        str(db_path)
    )

    connection.row_factory = sqlite3.Row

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
            ORDER BY dse.id ASC
            """,
            (
                dataset_version_id,
            ),
        ).fetchall()

    finally:
        connection.close()

    entries = []

    for row in rows:

        source = normalize_text(
            row["ar_td_latin"]
        )

        target = normalize_text(
            row["fr"]
        )

        entries.append(
            {
                "split_entry_id":
                    int(row["split_entry_id"]),

                "corpus_entry_id":
                    int(row["corpus_entry_id"]),

                "split":
                    str(row["split"]),

                "source":
                    source,

                "target":
                    target,
            }
        )

    return entries


def percentage(
    value: int | float,
    total: int | float,
) -> float:

    if total == 0:
        return 0.0

    return (
        100.0
        * value
        / total
    )


def calculate_oov(
    split_entries,
    vocabulary,
    side,
):
    tokens = []

    for entry in split_entries:
        tokens.extend(
            tokenize(
                entry[side]
            )
        )

    unknown = [
        token
        for token in tokens
        if token not in vocabulary
    ]

    return {
        "tokens":
            len(tokens),

        "unknown":
            len(unknown),

        "rate":
            percentage(
                len(unknown),
                len(tokens),
            ),

        "unique_unknown":
            Counter(
                unknown
            ),
    }


def pair_set(
    split_entries,
):
    return {
        (
            entry["source"],
            entry["target"],
        )
        for entry in split_entries
    }


def print_top_counter(
    counter: Counter,
    limit: int = 20,
):
    if not counter:
        print("Aucun.")
        return

    for token, count in counter.most_common(
        limit
    ):
        print(
            f"{token:<35} {count}"
        )


def main():
    parser = argparse.ArgumentParser(
        description=(
            "Audit scientifique du dataset KÉLOU"
        )
    )

    parser.add_argument(
        "--dataset-version-id",
        type=int,
        required=True,
        help=(
            "Identifiant de la version du dataset "
            "à analyser."
        ),
    )

    parser.add_argument(
        "--db-path",
        type=Path,
        default=DEFAULT_DB_PATH,
        help=(
            "Chemin vers la base SQLite KÉLOU."
        ),
    )

    args = parser.parse_args()

    entries = get_entries(
        dataset_version_id=
            args.dataset_version_id,

        db_path=
            args.db_path,
    )

    if not entries:
        raise SystemExit(
            "Aucune entrée trouvée pour "
            "cette version du dataset."
        )

    # ==============================================================
    # Splits
    # ==============================================================

    splits = defaultdict(
        list
    )

    for entry in entries:
        splits[
            entry["split"]
        ].append(
            entry
        )

    train = splits[
        "train"
    ]

    validation = splits[
        "validation"
    ]

    test = splits[
        "test"
    ]

    # ==============================================================
    # Paires vides
    # ==============================================================

    empty_source = [
        entry
        for entry in entries
        if not entry["source"]
    ]

    empty_target = [
        entry
        for entry in entries
        if not entry["target"]
    ]

    # ==============================================================
    # Doublons exacts
    # ==============================================================

    pair_counter = Counter(
        (
            entry["source"],
            entry["target"],
        )
        for entry in entries
    )

    duplicate_pairs = {
        pair: count
        for pair, count
        in pair_counter.items()
        if count > 1
    }

    duplicate_pair_occurrences = sum(
        count - 1
        for count
        in duplicate_pairs.values()
    )

    # ==============================================================
    # Sources répétées
    # ==============================================================

    source_counter = Counter(
        entry["source"]
        for entry in entries
        if entry["source"]
    )

    duplicated_sources = {
        source: count
        for source, count
        in source_counter.items()
        if count > 1
    }

    # ==============================================================
    # Sources identiques avec plusieurs traductions
    # ==============================================================

    source_to_targets = defaultdict(
        set
    )

    for entry in entries:

        if not entry["source"]:
            continue

        source_to_targets[
            entry["source"]
        ].add(
            entry["target"]
        )

    conflicting_sources = {
        source: targets
        for source, targets
        in source_to_targets.items()
        if len(targets) > 1
    }

    # ==============================================================
    # Variantes de casse
    # ==============================================================

    case_groups = defaultdict(
        set
    )

    for entry in entries:

        for token in tokenize(
            entry["source"]
        ):
            case_groups[
                token.lower()
            ].add(
                token
            )

    case_variants = {
        canonical: variants
        for canonical, variants
        in case_groups.items()
        if len(variants) > 1
    }

    # ==============================================================
    # Vocabulaire TRAIN
    # ==============================================================

    source_train_counter = Counter()

    target_train_counter = Counter()

    for entry in train:

        source_train_counter.update(
            tokenize(
                entry["source"]
            )
        )

        target_train_counter.update(
            tokenize(
                entry["target"]
            )
        )

    source_train_vocab = set(
        source_train_counter.keys()
    )

    target_train_vocab = set(
        target_train_counter.keys()
    )

    source_hapax = [
        token
        for token, count
        in source_train_counter.items()
        if count == 1
    ]

    target_hapax = [
        token
        for token, count
        in target_train_counter.items()
        if count == 1
    ]

    source_low_frequency = [
        token
        for token, count
        in source_train_counter.items()
        if count <= 2
    ]

    target_low_frequency = [
        token
        for token, count
        in target_train_counter.items()
        if count <= 2
    ]

    # ==============================================================
    # OOV
    # ==============================================================

    validation_source_oov = (
        calculate_oov(
            validation,
            source_train_vocab,
            "source",
        )
    )

    test_source_oov = (
        calculate_oov(
            test,
            source_train_vocab,
            "source",
        )
    )

    validation_target_oov = (
        calculate_oov(
            validation,
            target_train_vocab,
            "target",
        )
    )

    test_target_oov = (
        calculate_oov(
            test,
            target_train_vocab,
            "target",
        )
    )

    # ==============================================================
    # Chevauchement des splits
    # ==============================================================

    train_pairs = pair_set(
        train
    )

    validation_pairs = pair_set(
        validation
    )

    test_pairs = pair_set(
        test
    )

    train_validation_overlap = (
        train_pairs
        & validation_pairs
    )

    train_test_overlap = (
        train_pairs
        & test_pairs
    )

    validation_test_overlap = (
        validation_pairs
        & test_pairs
    )

    # ==============================================================
    # Chevauchement seulement par source
    # ==============================================================

    train_sources = {
        entry["source"]
        for entry in train
    }

    validation_sources = {
        entry["source"]
        for entry in validation
    }

    test_sources = {
        entry["source"]
        for entry in test
    }

    train_validation_source_overlap = (
        train_sources
        & validation_sources
    )

    train_test_source_overlap = (
        train_sources
        & test_sources
    )

    validation_test_source_overlap = (
        validation_sources
        & test_sources
    )

    # ==============================================================
    # Longueurs
    # ==============================================================

    source_lengths = [
        len(
            tokenize(
                entry["source"]
            )
        )
        for entry in entries
        if entry["source"]
    ]

    target_lengths = [
        len(
            tokenize(
                entry["target"]
            )
        )
        for entry in entries
        if entry["target"]
    ]

    source_long_sentences = [
        entry
        for entry in entries
        if len(
            tokenize(
                entry["source"]
            )
        ) > 40
    ]

    target_long_sentences = [
        entry
        for entry in entries
        if len(
            tokenize(
                entry["target"]
            )
        ) > 40
    ]

    # ==============================================================
    # Rapport
    # ==============================================================

    print()

    print(
        "=" * 76
    )

    print(
        "KÉLOU — AUDIT SCIENTIFIQUE "
        f"DATASET V{args.dataset_version_id}"
    )

    print(
        "=" * 76
    )

    # --------------------------------------------------------------
    # Répartition
    # --------------------------------------------------------------

    print(
        "\nRÉPARTITION"
    )

    print(
        "-" * 76
    )

    print(
        f"Total                    : {len(entries)}"
    )

    print(
        f"Train                    : {len(train)}"
    )

    print(
        f"Validation               : {len(validation)}"
    )

    print(
        f"Test                     : {len(test)}"
    )

    unknown_splits = {
        name: len(values)
        for name, values
        in splits.items()
        if name
        not in {
            "train",
            "validation",
            "test",
        }
    }

    if unknown_splits:
        print(
            f"Splits inattendus         : "
            f"{unknown_splits}"
        )

    # --------------------------------------------------------------
    # Qualité structurelle
    # --------------------------------------------------------------

    print(
        "\nQUALITÉ STRUCTURELLE"
    )

    print(
        "-" * 76
    )

    print(
        f"Sources vides            : "
        f"{len(empty_source)}"
    )

    print(
        f"Cibles vides             : "
        f"{len(empty_target)}"
    )

    print(
        f"Paires dupliquées        : "
        f"{len(duplicate_pairs)}"
    )

    print(
        f"Occurrences en trop      : "
        f"{duplicate_pair_occurrences}"
    )

    print(
        f"Sources répétées         : "
        f"{len(duplicated_sources)}"
    )

    print(
        f"Sources multi-traductions: "
        f"{len(conflicting_sources)}"
    )

    # --------------------------------------------------------------
    # Vocabulaire
    # --------------------------------------------------------------

    print(
        "\nVOCABULAIRE TRAIN"
    )

    print(
        "-" * 76
    )

    print(
        f"Vocabulaire source       : "
        f"{len(source_train_vocab)}"
    )

    print(
        f"Vocabulaire cible        : "
        f"{len(target_train_vocab)}"
    )

    print(
        f"Hapax source             : "
        f"{len(source_hapax)} "
        f"("
        f"{percentage(len(source_hapax), len(source_train_vocab)):.2f} %"
        f")"
    )

    print(
        f"Hapax cible              : "
        f"{len(target_hapax)} "
        f"("
        f"{percentage(len(target_hapax), len(target_train_vocab)):.2f} %"
        f")"
    )

    print(
        f"Source fréquence <= 2    : "
        f"{len(source_low_frequency)}"
    )

    print(
        f"Cible fréquence <= 2     : "
        f"{len(target_low_frequency)}"
    )

    # --------------------------------------------------------------
    # Casse
    # --------------------------------------------------------------

    print(
        "\nCASSE / ROMANISATION"
    )

    print(
        "-" * 76
    )

    print(
        "Groupes avec variantes "
        f"de casse : {len(case_variants)}"
    )

    if case_variants:

        for (
            canonical,
            variants,
        ) in list(
            sorted(
                case_variants.items(),
                key=lambda item:
                    len(item[1]),
                reverse=True,
            )
        )[:20]:

            print(
                f"  {canonical:<24} -> "
                f"{sorted(variants)}"
            )

    # --------------------------------------------------------------
    # OOV source
    # --------------------------------------------------------------

    print(
        "\nOOV SOURCE"
    )

    print(
        "-" * 76
    )

    print(
        "Validation               : "
        f"{validation_source_oov['unknown']} / "
        f"{validation_source_oov['tokens']} "
        f"("
        f"{validation_source_oov['rate']:.2f} %"
        f")"
    )

    print(
        "Test                     : "
        f"{test_source_oov['unknown']} / "
        f"{test_source_oov['tokens']} "
        f"("
        f"{test_source_oov['rate']:.2f} %"
        f")"
    )

    # --------------------------------------------------------------
    # OOV cible
    # --------------------------------------------------------------

    print(
        "\nOOV CIBLE"
    )

    print(
        "-" * 76
    )

    print(
        "Validation               : "
        f"{validation_target_oov['unknown']} / "
        f"{validation_target_oov['tokens']} "
        f"("
        f"{validation_target_oov['rate']:.2f} %"
        f")"
    )

    print(
        "Test                     : "
        f"{test_target_oov['unknown']} / "
        f"{test_target_oov['tokens']} "
        f"("
        f"{test_target_oov['rate']:.2f} %"
        f")"
    )

    # --------------------------------------------------------------
    # Top OOV
    # --------------------------------------------------------------

    print(
        "\nTOP 20 OOV SOURCE — VALIDATION"
    )

    print(
        "-" * 76
    )

    print_top_counter(
        validation_source_oov[
            "unique_unknown"
        ]
    )

    print(
        "\nTOP 20 OOV SOURCE — TEST"
    )

    print(
        "-" * 76
    )

    print_top_counter(
        test_source_oov[
            "unique_unknown"
        ]
    )

    # --------------------------------------------------------------
    # Chevauchements
    # --------------------------------------------------------------

    print(
        "\nCHEVAUCHEMENT EXACT DES PAIRES"
    )

    print(
        "-" * 76
    )

    print(
        f"Train ↔ Validation       : "
        f"{len(train_validation_overlap)}"
    )

    print(
        f"Train ↔ Test             : "
        f"{len(train_test_overlap)}"
    )

    print(
        f"Validation ↔ Test        : "
        f"{len(validation_test_overlap)}"
    )

    print(
        "\nCHEVAUCHEMENT DES SOURCES"
    )

    print(
        "-" * 76
    )

    print(
        f"Train ↔ Validation       : "
        f"{len(train_validation_source_overlap)}"
    )

    print(
        f"Train ↔ Test             : "
        f"{len(train_test_source_overlap)}"
    )

    print(
        f"Validation ↔ Test        : "
        f"{len(validation_test_source_overlap)}"
    )

    # --------------------------------------------------------------
    # Longueurs
    # --------------------------------------------------------------

    print(
        "\nLONGUEUR DES PHRASES"
    )

    print(
        "-" * 76
    )

    print(
        f"Source max               : "
        f"{max(source_lengths) if source_lengths else 0} tokens"
    )

    print(
        f"Source moyenne           : "
        f"{(
            sum(source_lengths)
            / len(source_lengths)
        ) if source_lengths else 0:.2f}"
    )

    print(
        f"Cible max                : "
        f"{max(target_lengths) if target_lengths else 0} tokens"
    )

    print(
        f"Cible moyenne            : "
        f"{(
            sum(target_lengths)
            / len(target_lengths)
        ) if target_lengths else 0:.2f}"
    )

    print(
        f"Sources > 40 tokens      : "
        f"{len(source_long_sentences)}"
    )

    print(
        f"Cibles > 40 tokens       : "
        f"{len(target_long_sentences)}"
    )

    # --------------------------------------------------------------
    # Diagnostic automatique
    # --------------------------------------------------------------

    print(
        "\nDIAGNOSTIC RAPIDE"
    )

    print(
        "-" * 76
    )

    diagnostics = []

    if (
        empty_source
        or empty_target
    ):
        diagnostics.append(
            "⚠ Des phrases vides sont présentes."
        )

    if duplicate_pairs:
        diagnostics.append(
            "⚠ Des paires source/cible dupliquées "
            "sont présentes."
        )

    if conflicting_sources:
        diagnostics.append(
            "⚠ Certaines phrases source possèdent "
            "plusieurs traductions différentes."
        )

    if case_variants:
        diagnostics.append(
            "⚠ Des variantes de casse fragmentent "
            "le vocabulaire source."
        )

    if (
        validation_source_oov["rate"]
        > 2
        or test_source_oov["rate"]
        > 2
    ):
        diagnostics.append(
            "⚠ Le taux OOV source est significatif."
        )

    if source_train_vocab:

        hapax_rate = percentage(
            len(source_hapax),
            len(source_train_vocab),
        )

        if hapax_rate > 30:
            diagnostics.append(
                "⚠ Une forte proportion du vocabulaire "
                "source n'apparaît qu'une seule fois."
            )

    if (
        train_validation_overlap
        or train_test_overlap
        or validation_test_overlap
    ):
        diagnostics.append(
            "⚠ Des paires identiques sont présentes "
            "dans plusieurs splits : fuite potentielle."
        )

    if (
        train_validation_source_overlap
        or train_test_source_overlap
        or validation_test_source_overlap
    ):
        diagnostics.append(
            "⚠ Certaines sources apparaissent dans "
            "plusieurs splits."
        )

    if not diagnostics:
        diagnostics.append(
            "✓ Aucun problème majeur détecté "
            "par les contrôles automatiques."
        )

    for diagnostic in diagnostics:
        print(
            diagnostic
        )

    # --------------------------------------------------------------
    # Fin
    # --------------------------------------------------------------

    print()

    print(
        "=" * 76
    )


if __name__ == "__main__":
    main()