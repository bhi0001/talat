from __future__ import annotations

import csv
import json
import sqlite3
from pathlib import Path

from sacrebleu.metrics import BLEU, CHRF, TER


PROJECT_ROOT = Path(__file__).resolve().parent.parent

DEFAULT_CONFIG_PATH = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "hybrid_campaign_01"
    / "config.json"
)


def resolve_path(path: str) -> Path:
    """
    Convertit un chemin relatif au projet KÉLOU
    en chemin absolu.
    """

    value = Path(path)

    if value.is_absolute():
        return value

    return PROJECT_ROOT / value


def load_config(
    config_path: Path,
) -> dict:
    """
    Charge la configuration JSON
    de la campagne hybride.
    """

    if not config_path.is_file():
        raise FileNotFoundError(
            f"Configuration introuvable : {config_path}"
        )

    with config_path.open(
        "r",
        encoding="utf-8",
    ) as file:
        return json.load(file)


def validate_paths(
    config: dict,
) -> dict[str, Path]:
    """
    Vérifie l'existence des principaux
    artefacts utilisés par la campagne.
    """

    paths = {
        "database": resolve_path(
            config["dataset"]["db_path"]
        ),
        "model_dir": resolve_path(
            config["transformer"]["model_dir"]
        ),
        "checkpoint": resolve_path(
            config["transformer"]["checkpoint"]
        ),
        "tokenizer_dir": resolve_path(
            config["transformer"]["tokenizer_dir"]
        ),
        "lexicon": resolve_path(
            config["lexicon"]["path"]
        ),
        "reference_evaluation": resolve_path(
            config["reference_evaluation"]["path"]
        ),
        "output_dir": resolve_path(
            config["output_dir"]
        ),
    }

    required_files = [
        "database",
        "checkpoint",
        "lexicon",
        "reference_evaluation",
    ]

    required_directories = [
        "model_dir",
        "tokenizer_dir",
    ]

    for key in required_files:
        if not paths[key].is_file():
            raise FileNotFoundError(
                f"Fichier introuvable [{key}] : "
                f"{paths[key]}"
            )

    for key in required_directories:
        if not paths[key].is_dir():
            raise NotADirectoryError(
                f"Répertoire introuvable [{key}] : "
                f"{paths[key]}"
            )

    paths["output_dir"].mkdir(
        parents=True,
        exist_ok=True,
    )

    return paths


def load_test_entries(
    db_path: Path,
    dataset_version_id: int,
    split: str,
) -> list[dict]:
    """
    Charge les entrées du split demandé
    depuis la base SQLite KÉLOU.
    """

    if not db_path.is_file():
        raise FileNotFoundError(
            f"Base SQLite introuvable : {db_path}"
        )

    connection = sqlite3.connect(
        str(db_path)
    )

    connection.row_factory = sqlite3.Row

    try:
        sql = """
            SELECT
                ce.id AS corpus_entry_id,
                ce.ar_td_latin AS source,
                ce.fr AS reference,
                ce.domain AS domain,
                ce.register AS register,
                ce.quality_score AS quality_score
            FROM dataset_split_entries AS dse
            INNER JOIN corpus_entries AS ce
                ON ce.id = dse.corpus_entry_id
            WHERE dse.dataset_version_id = ?
              AND dse.split = ?
            ORDER BY dse.id
        """

        rows = connection.execute(
            sql,
            (
                dataset_version_id,
                split,
            ),
        ).fetchall()

        return [
            dict(row)
            for row in rows
        ]

    finally:
        connection.close()


def validate_test_entries(
    entries: list[dict],
    expected_count: int,
) -> None:
    """
    Vérifie le nombre et le contenu minimal
    des entrées du split.
    """

    actual_count = len(entries)

    if actual_count != expected_count:
        raise RuntimeError(
            "Nombre d'entrées inattendu : "
            f"{actual_count} au lieu de "
            f"{expected_count}."
        )

    for index, entry in enumerate(
        entries,
        start=1,
    ):
        if not entry.get("source"):
            raise RuntimeError(
                f"Source vide détectée à l'entrée {index}."
            )

        if not entry.get("reference"):
            raise RuntimeError(
                f"Référence vide détectée à l'entrée {index}."
            )


def load_reference_evaluation(
    csv_path: Path,
) -> list[dict]:
    """
    Charge le fichier CSV de l'évaluation Transformer
    utilisée comme baseline de référence.
    """

    if not csv_path.is_file():
        raise FileNotFoundError(
            f"Evaluation de référence introuvable : {csv_path}"
        )

    with csv_path.open(
        "r",
        encoding="utf-8",
        newline="",
    ) as file:
        reader = csv.DictReader(file)

        rows = [
            dict(row)
            for row in reader
        ]

    if not rows:
        raise RuntimeError(
            "Le fichier d'évaluation de référence est vide."
        )

    return rows


def validate_reference_alignment(
    entries: list[dict],
    reference_rows: list[dict],
) -> None:
    """
    Vérifie que SQLite et le CSV Transformer
    correspondent exactement.
    """

    if len(entries) != len(reference_rows):
        raise RuntimeError(
            "Nombre d'entrées différent entre SQLite "
            "et l'évaluation de référence : "
            f"{len(entries)} vs {len(reference_rows)}."
        )

    for index, (
        entry,
        reference_row,
    ) in enumerate(
        zip(
            entries,
            reference_rows,
        ),
        start=1,
    ):
        sqlite_id = int(
            entry["corpus_entry_id"]
        )

        csv_id = int(
            reference_row["corpus_entry_id"]
        )

        sqlite_source = str(
            entry["source"]
        ).strip()

        csv_source = str(
            reference_row["source"]
        ).strip()

        if (
            sqlite_id != csv_id
            or sqlite_source != csv_source
        ):
            raise RuntimeError(
                "Désalignement détecté entre SQLite "
                "et l'évaluation de référence. "
                f"Position {index} : "
                f"SQLite ID={sqlite_id}, "
                f"CSV ID={csv_id} | "
                f"SQLite source='{sqlite_source}', "
                f"CSV source='{csv_source}'."
            )


def normalize_source(
    text: str,
) -> str:
    """
    Normalisation minimale de la source.
    """

    return " ".join(
        str(text)
        .strip()
        .lower()
        .split()
    )


def normalize_for_exact_match(
    text: str,
) -> str:
    """
    Normalisation légère utilisée
    pour l'Exact Match.
    """

    return " ".join(
        str(text)
        .strip()
        .lower()
        .replace("’", "'")
        .split()
    )


def is_single_word(
    text: str,
) -> bool:
    """
    Retourne True si l'entrée contient
    exactement un mot.
    """

    normalized = normalize_source(
        text
    )

    if not normalized:
        return False

    return len(
        normalized.split()
    ) == 1


def load_high_confidence_lexicon(
    csv_path: Path,
) -> dict[str, dict]:
    """
    Charge le lexique haute confiance.
    """

    if not csv_path.is_file():
        raise FileNotFoundError(
            f"Lexique introuvable : {csv_path}"
        )

    lexicon: dict[str, dict] = {}

    with csv_path.open(
        "r",
        encoding="utf-8",
        newline="",
    ) as file:
        reader = csv.DictReader(file)

        required_columns = {
            "source",
            "fr",
            "occurrences",
            "avg_quality",
            "domains",
            "registers",
        }

        available_columns = set(
            reader.fieldnames or []
        )

        missing_columns = (
            required_columns
            - available_columns
        )

        if missing_columns:
            raise RuntimeError(
                "Colonnes manquantes dans le lexique : "
                + ", ".join(
                    sorted(
                        missing_columns
                    )
                )
            )

        for row in reader:
            source = normalize_source(
                row["source"]
            )

            if not source:
                continue

            if source in lexicon:
                raise RuntimeError(
                    "Doublon détecté dans le lexique "
                    f"haute confiance : {source}"
                )

            lexicon[source] = {
                "source": str(
                    row["source"]
                ).strip(),
                "fr": str(
                    row["fr"]
                ).strip(),
                "occurrences": int(
                    row["occurrences"]
                ),
                "avg_quality": float(
                    row["avg_quality"]
                ),
                "domains": str(
                    row["domains"]
                ).strip(),
                "registers": str(
                    row["registers"]
                ).strip(),
            }

    if not lexicon:
        raise RuntimeError(
            "Le lexique haute confiance est vide."
        )

    return lexicon


def analyse_lexical_coverage(
    entries: list[dict],
    lexicon: dict[str, dict],
) -> dict:
    """
    Mesure la couverture lexicale
    sur les mots isolés.
    """

    single_word_entries = []
    covered_entries = []
    uncovered_entries = []

    for entry in entries:
        source = str(
            entry["source"]
        ).strip()

        if not is_single_word(
            source
        ):
            continue

        normalized = normalize_source(
            source
        )

        single_word_entries.append(
            entry
        )

        if normalized in lexicon:
            covered_entries.append(
                {
                    "entry": entry,
                    "lexicon": lexicon[
                        normalized
                    ],
                }
            )
        else:
            uncovered_entries.append(
                entry
            )

    total_single_words = len(
        single_word_entries
    )

    total_covered = len(
        covered_entries
    )

    total_uncovered = len(
        uncovered_entries
    )

    coverage_rate = (
        total_covered
        / total_single_words
        * 100
        if total_single_words
        else 0.0
    )

    return {
        "single_word_entries":
            single_word_entries,
        "covered_entries":
            covered_entries,
        "uncovered_entries":
            uncovered_entries,
        "total_single_words":
            total_single_words,
        "total_covered":
            total_covered,
        "total_uncovered":
            total_uncovered,
        "coverage_rate":
            coverage_rate,
    }


def compute_chrf(
    hypothesis: str,
    reference: str,
) -> float:
    """
    Calcule chrF phrase-à-phrase.
    """

    score = CHRF().sentence_score(
        hypothesis,
        [reference],
    )

    return round(
        float(score.score),
        4,
    )


def compute_ter(
    hypothesis: str,
    reference: str,
) -> float:
    """
    Calcule TER phrase-à-phrase.
    """

    score = TER().sentence_score(
        hypothesis,
        [reference],
    )

    return round(
        float(score.score),
        4,
    )


def compare_lexicon_vs_transformer(
    covered_entries: list[dict],
    reference_rows: list[dict],
) -> dict:
    """
    Compare le lexique au Transformer
    sur les mots isolés couverts.
    """

    reference_by_id = {
        int(row["corpus_entry_id"]): row
        for row in reference_rows
    }

    detailed_rows = []

    transformer_exact = 0
    lexicon_exact = 0

    transformer_chrf_scores = []
    lexicon_chrf_scores = []

    transformer_ter_scores = []
    lexicon_ter_scores = []

    lexicon_better_chrf = 0
    transformer_better_chrf = 0
    equal_chrf = 0

    for item in covered_entries:
        entry = item["entry"]
        lexical = item["lexicon"]

        corpus_entry_id = int(
            entry["corpus_entry_id"]
        )

        if corpus_entry_id not in reference_by_id:
            raise RuntimeError(
                "Entrée absente de la baseline : "
                f"{corpus_entry_id}"
            )

        baseline = reference_by_id[
            corpus_entry_id
        ]

        source = str(
            entry["source"]
        ).strip()

        reference = str(
            entry["reference"]
        ).strip()

        transformer_prediction = str(
            baseline["prediction"]
        ).strip()

        lexicon_prediction = str(
            lexical["fr"]
        ).strip()

        transformer_exact_match = (
            normalize_for_exact_match(
                transformer_prediction
            )
            ==
            normalize_for_exact_match(
                reference
            )
        )

        lexicon_exact_match = (
            normalize_for_exact_match(
                lexicon_prediction
            )
            ==
            normalize_for_exact_match(
                reference
            )
        )

        if transformer_exact_match:
            transformer_exact += 1

        if lexicon_exact_match:
            lexicon_exact += 1

        transformer_chrf = compute_chrf(
            transformer_prediction,
            reference,
        )

        lexicon_chrf = compute_chrf(
            lexicon_prediction,
            reference,
        )

        transformer_ter = compute_ter(
            transformer_prediction,
            reference,
        )

        lexicon_ter = compute_ter(
            lexicon_prediction,
            reference,
        )

        transformer_chrf_scores.append(
            transformer_chrf
        )

        lexicon_chrf_scores.append(
            lexicon_chrf
        )

        transformer_ter_scores.append(
            transformer_ter
        )

        lexicon_ter_scores.append(
            lexicon_ter
        )

        if lexicon_chrf > transformer_chrf:
            lexicon_better_chrf += 1

        elif transformer_chrf > lexicon_chrf:
            transformer_better_chrf += 1

        else:
            equal_chrf += 1

        detailed_rows.append(
            {
                "corpus_entry_id":
                    corpus_entry_id,
                "source":
                    source,
                "reference":
                    reference,
                "transformer_prediction":
                    transformer_prediction,
                "lexicon_prediction":
                    lexicon_prediction,
                "transformer_exact_match":
                    transformer_exact_match,
                "lexicon_exact_match":
                    lexicon_exact_match,
                "transformer_chrf":
                    transformer_chrf,
                "lexicon_chrf":
                    lexicon_chrf,
                "transformer_ter":
                    transformer_ter,
                "lexicon_ter":
                    lexicon_ter,
                "lexicon_avg_quality":
                    lexical["avg_quality"],
            }
        )

    total = len(
        detailed_rows
    )

    if total == 0:
        raise RuntimeError(
            "Aucune entrée lexicale couverte à comparer."
        )

    return {
        "total":
            total,
        "transformer_exact":
            transformer_exact,
        "lexicon_exact":
            lexicon_exact,
        "transformer_exact_rate":
            transformer_exact
            / total
            * 100,
        "lexicon_exact_rate":
            lexicon_exact
            / total
            * 100,
        "transformer_chrf_mean":
            sum(
                transformer_chrf_scores
            )
            / total,
        "lexicon_chrf_mean":
            sum(
                lexicon_chrf_scores
            )
            / total,
        "transformer_ter_mean":
            sum(
                transformer_ter_scores
            )
            / total,
        "lexicon_ter_mean":
            sum(
                lexicon_ter_scores
            )
            / total,
        "lexicon_better_chrf":
            lexicon_better_chrf,
        "transformer_better_chrf":
            transformer_better_chrf,
        "equal_chrf":
            equal_chrf,
        "details":
            detailed_rows,
    }


def save_lexical_comparison(
    output_path: Path,
    rows: list[dict],
) -> None:
    """
    Sauvegarde la comparaison détaillée
    Lexique vs Transformer.
    """

    if not rows:
        raise RuntimeError(
            "Aucune comparaison à sauvegarder."
        )

    fieldnames = [
        "corpus_entry_id",
        "source",
        "reference",
        "transformer_prediction",
        "lexicon_prediction",
        "transformer_exact_match",
        "lexicon_exact_match",
        "transformer_chrf",
        "lexicon_chrf",
        "transformer_ter",
        "lexicon_ter",
        "lexicon_avg_quality",
    ]

    with output_path.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as file:
        writer = csv.DictWriter(
            file,
            fieldnames=fieldnames,
        )

        writer.writeheader()

        writer.writerows(
            rows
        )


def build_hybrid_predictions(
    entries: list[dict],
    reference_rows: list[dict],
    lexicon: dict[str, dict],
) -> dict:
    """
    Construit les prédictions du système
    KÉLOU Hybrid.

    Règle :
    - mot isolé couvert par le lexique haute confiance :
      traduction lexicale directe ;
    - sinon :
      prédiction Transformer existante.
    """

    baseline_by_id = {
        int(row["corpus_entry_id"]): row
        for row in reference_rows
    }

    rows = []

    lexical_count = 0
    transformer_count = 0

    for entry in entries:
        corpus_entry_id = int(
            entry["corpus_entry_id"]
        )

        if corpus_entry_id not in baseline_by_id:
            raise RuntimeError(
                "Entrée absente de la baseline : "
                f"{corpus_entry_id}"
            )

        baseline = baseline_by_id[
            corpus_entry_id
        ]

        source = str(
            entry["source"]
        ).strip()

        reference = str(
            entry["reference"]
        ).strip()

        transformer_prediction = str(
            baseline["prediction"]
        ).strip()

        normalized_source = normalize_source(
            source
        )

        use_lexicon = (
            is_single_word(source)
            and normalized_source in lexicon
        )

        if use_lexicon:
            hybrid_prediction = str(
                lexicon[
                    normalized_source
                ]["fr"]
            ).strip()

            route = "lexicon"

            lexical_count += 1

        else:
            hybrid_prediction = (
                transformer_prediction
            )

            route = "transformer"

            transformer_count += 1

        rows.append(
            {
                "corpus_entry_id":
                    corpus_entry_id,
                "source":
                    source,
                "reference":
                    reference,
                "transformer_prediction":
                    transformer_prediction,
                "hybrid_prediction":
                    hybrid_prediction,
                "route":
                    route,
                "domain":
                    entry.get("domain"),
                "register":
                    entry.get("register"),
                "quality_score":
                    entry.get("quality_score"),
            }
        )

    if (
        lexical_count
        + transformer_count
        != len(entries)
    ):
        raise RuntimeError(
            "Erreur de comptage des routes hybrides."
        )

    return {
        "rows":
            rows,
        "lexical_count":
            lexical_count,
        "transformer_count":
            transformer_count,
    }


def compute_corpus_metrics(
    rows: list[dict],
    prediction_field: str,
) -> dict[str, float]:
    """
    Calcule BLEU, chrF et TER
    au niveau corpus.
    """

    if not rows:
        raise RuntimeError(
            "Aucune ligne disponible pour "
            "calculer les métriques corpus."
        )

    hypotheses = [
        str(
            row[prediction_field]
        ).strip()
        for row in rows
    ]

    references = [
        str(
            row["reference"]
        ).strip()
        for row in rows
    ]

    bleu = BLEU().corpus_score(
        hypotheses,
        [references],
    )

    chrf = CHRF().corpus_score(
        hypotheses,
        [references],
    )

    ter = TER().corpus_score(
        hypotheses,
        [references],
    )

    return {
        "bleu": round(
            float(bleu.score),
            4,
        ),
        "chrf": round(
            float(chrf.score),
            4,
        ),
        "ter": round(
            float(ter.score),
            4,
        ),
    }


def save_hybrid_predictions(
    output_path: Path,
    rows: list[dict],
) -> None:
    """
    Sauvegarde les prédictions du système hybride.
    """

    if not rows:
        raise RuntimeError(
            "Aucune prédiction hybride à sauvegarder."
        )

    fieldnames = [
        "corpus_entry_id",
        "source",
        "reference",
        "transformer_prediction",
        "hybrid_prediction",
        "route",
        "domain",
        "register",
        "quality_score",
    ]

    with output_path.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as file:
        writer = csv.DictWriter(
            file,
            fieldnames=fieldnames,
        )

        writer.writeheader()

        writer.writerows(
            rows
        )


def save_hybrid_metrics(
    output_path: Path,
    transformer_metrics: dict,
    hybrid_metrics: dict,
    hybrid_result: dict,
    lexical_analysis: dict,
) -> None:
    """
    Sauvegarde une synthèse JSON des résultats
    de la campagne hybride.
    """

    payload = {
        "transformer_only": transformer_metrics,
        "kelou_hybrid": hybrid_metrics,
        "gains": {
            "bleu": round(
                hybrid_metrics["bleu"]
                - transformer_metrics["bleu"],
                4,
            ),
            "chrf": round(
                hybrid_metrics["chrf"]
                - transformer_metrics["chrf"],
                4,
            ),
            "ter_reduction": round(
                transformer_metrics["ter"]
                - hybrid_metrics["ter"],
                4,
            ),
        },
        "routing": {
            "total": (
                hybrid_result["lexical_count"]
                + hybrid_result["transformer_count"]
            ),
            "lexicon": hybrid_result[
                "lexical_count"
            ],
            "transformer": hybrid_result[
                "transformer_count"
            ],
        },
        "lexical_coverage": {
            "single_words": lexical_analysis[
                "total_single_words"
            ],
            "covered": lexical_analysis[
                "total_covered"
            ],
            "uncovered": lexical_analysis[
                "total_uncovered"
            ],
            "coverage_rate": round(
                lexical_analysis[
                    "coverage_rate"
                ],
                4,
            ),
        },
    }

    with output_path.open(
        "w",
        encoding="utf-8",
    ) as file:
        json.dump(
            payload,
            file,
            ensure_ascii=False,
            indent=2,
        )


def source_length_bucket(
    source: str,
) -> str:
    """
    Classe une source selon son nombre de mots.
    """

    normalized = normalize_source(
        source
    )

    word_count = len(
        normalized.split()
    )

    if word_count == 1:
        return "1_word"

    if 2 <= word_count <= 3:
        return "2_3_words"

    if 4 <= word_count <= 6:
        return "4_6_words"

    if 7 <= word_count <= 10:
        return "7_10_words"

    return "over_10_words"


def analyse_by_length(
    rows: list[dict],
) -> list[dict]:
    """
    Compare le Transformer et KÉLOU Hybrid
    selon la longueur de la source.
    """

    bucket_order = [
        "1_word",
        "2_3_words",
        "4_6_words",
        "7_10_words",
        "over_10_words",
    ]

    bucket_labels = {
        "1_word": "1 mot",
        "2_3_words": "2-3 mots",
        "4_6_words": "4-6 mots",
        "7_10_words": "7-10 mots",
        "over_10_words": ">10 mots",
    }

    groups: dict[str, list[dict]] = {
        bucket: []
        for bucket in bucket_order
    }

    for row in rows:
        bucket = source_length_bucket(
            row["source"]
        )

        groups[bucket].append(
            row
        )

    results = []

    for bucket in bucket_order:
        group_rows = groups[
            bucket
        ]

        if not group_rows:
            continue

        transformer_metrics = compute_corpus_metrics(
            rows=group_rows,
            prediction_field=
                "transformer_prediction",
        )

        hybrid_metrics = compute_corpus_metrics(
            rows=group_rows,
            prediction_field=
                "hybrid_prediction",
        )

        lexical_count = sum(
            1
            for row in group_rows
            if row["route"] == "lexicon"
        )

        transformer_count = sum(
            1
            for row in group_rows
            if row["route"] == "transformer"
        )

        results.append(
            {
                "bucket":
                    bucket,
                "label":
                    bucket_labels[bucket],
                "count":
                    len(group_rows),
                "lexicon_routes":
                    lexical_count,
                "transformer_routes":
                    transformer_count,

                "transformer_bleu":
                    transformer_metrics["bleu"],
                "hybrid_bleu":
                    hybrid_metrics["bleu"],
                "bleu_gain":
                    round(
                        hybrid_metrics["bleu"]
                        - transformer_metrics["bleu"],
                        4,
                    ),

                "transformer_chrf":
                    transformer_metrics["chrf"],
                "hybrid_chrf":
                    hybrid_metrics["chrf"],
                "chrf_gain":
                    round(
                        hybrid_metrics["chrf"]
                        - transformer_metrics["chrf"],
                        4,
                    ),

                "transformer_ter":
                    transformer_metrics["ter"],
                "hybrid_ter":
                    hybrid_metrics["ter"],
                "ter_reduction":
                    round(
                        transformer_metrics["ter"]
                        - hybrid_metrics["ter"],
                        4,
                    ),
            }
        )

    total_rows = sum(
        row["count"]
        for row in results
    )

    if total_rows != len(rows):
        raise RuntimeError(
            "Erreur dans l'analyse par longueur : "
            f"{total_rows} entrées classées "
            f"sur {len(rows)}."
        )

    return results


def validate_length_analysis(
    rows: list[dict],
) -> None:
    """
    Vérifie la cohérence scientifique du routage.

    Avec la règle actuelle de KÉLOU,
    seules les sources d'un mot peuvent
    utiliser le lexique.
    """

    for row in rows:
        if (
            row["bucket"] != "1_word"
            and row["lexicon_routes"] != 0
        ):
            raise RuntimeError(
                "Route lexicale inattendue dans "
                f"la catégorie {row['label']} : "
                f"{row['lexicon_routes']}."
            )

        if row["bucket"] != "1_word":
            if (
                row["transformer_bleu"]
                != row["hybrid_bleu"]
                or row["transformer_chrf"]
                != row["hybrid_chrf"]
                or row["transformer_ter"]
                != row["hybrid_ter"]
            ):
                raise RuntimeError(
                    "Les métriques Transformer et Hybrid "
                    "devraient être identiques pour "
                    f"la catégorie {row['label']}."
                )


def save_length_analysis(
    output_path: Path,
    rows: list[dict],
) -> None:
    """
    Sauvegarde l'analyse par longueur
    dans un fichier CSV.
    """

    if not rows:
        raise RuntimeError(
            "Aucune analyse par longueur "
            "à sauvegarder."
        )

    fieldnames = [
        "bucket",
        "label",
        "count",
        "lexicon_routes",
        "transformer_routes",
        "transformer_bleu",
        "hybrid_bleu",
        "bleu_gain",
        "transformer_chrf",
        "hybrid_chrf",
        "chrf_gain",
        "transformer_ter",
        "hybrid_ter",
        "ter_reduction",
    ]

    with output_path.open(
        "w",
        encoding="utf-8",
        newline="",
    ) as file:

        writer = csv.DictWriter(
            file,
            fieldnames=fieldnames,
        )

        writer.writeheader()

        writer.writerows(
            rows
        )


def main() -> None:
    print("=" * 80)
    print("KÉLOU — HYBRID EVALUATION CAMPAIGN")
    print("=" * 80)

    # ------------------------------------------------------------------
    # Configuration
    # ------------------------------------------------------------------

    config = load_config(
        DEFAULT_CONFIG_PATH
    )

    paths = validate_paths(
        config
    )

    # ------------------------------------------------------------------
    # Dataset
    # ------------------------------------------------------------------

    entries = load_test_entries(
        db_path=paths["database"],
        dataset_version_id=
            config["dataset"]["version_id"],
        split=config["dataset"]["split"],
    )

    expected_count = int(
        config["dataset"]["sentence_count"]
    )

    validate_test_entries(
        entries=entries,
        expected_count=expected_count,
    )

    actual_count = len(
        entries
    )

    # ------------------------------------------------------------------
    # Baseline Transformer
    # ------------------------------------------------------------------

    reference_rows = load_reference_evaluation(
        paths["reference_evaluation"]
    )

    validate_reference_alignment(
        entries=entries,
        reference_rows=reference_rows,
    )

    # ------------------------------------------------------------------
    # Lexique haute confiance
    # ------------------------------------------------------------------

    lexicon = load_high_confidence_lexicon(
        paths["lexicon"]
    )

    lexical_analysis = analyse_lexical_coverage(
        entries=entries,
        lexicon=lexicon,
    )

    # ------------------------------------------------------------------
    # Comparaison lexique vs Transformer
    # ------------------------------------------------------------------

    lexical_comparison = compare_lexicon_vs_transformer(
        covered_entries=
            lexical_analysis["covered_entries"],
        reference_rows=
            reference_rows,
    )

    comparison_csv = (
        paths["output_dir"]
        / "lexicon_vs_transformer.csv"
    )

    save_lexical_comparison(
        output_path=comparison_csv,
        rows=lexical_comparison[
            "details"
        ],
    )

    # ------------------------------------------------------------------
    # Construction KÉLOU Hybrid
    # ------------------------------------------------------------------

    hybrid_result = build_hybrid_predictions(
        entries=entries,
        reference_rows=reference_rows,
        lexicon=lexicon,
    )

    hybrid_rows = hybrid_result[
        "rows"
    ]

    if len(hybrid_rows) != actual_count:
        raise RuntimeError(
            "Nombre de prédictions hybrides incorrect : "
            f"{len(hybrid_rows)} au lieu de "
            f"{actual_count}."
        )

    if (
        hybrid_result["lexical_count"]
        != lexical_analysis["total_covered"]
    ):
        raise RuntimeError(
            "Le nombre de routes lexicales ne correspond "
            "pas au nombre de mots couverts."
        )

    # ------------------------------------------------------------------
    # Métriques corpus
    # ------------------------------------------------------------------

    transformer_metrics = compute_corpus_metrics(
        rows=hybrid_rows,
        prediction_field=
            "transformer_prediction",
    )

    hybrid_metrics = compute_corpus_metrics(
        rows=hybrid_rows,
        prediction_field=
            "hybrid_prediction",
    )

    # ------------------------------------------------------------------
    # Analyse par longueur de source
    # ------------------------------------------------------------------

    length_analysis = analyse_by_length(
        hybrid_rows
    )

    validate_length_analysis(
        length_analysis
    )

    # ------------------------------------------------------------------
    # Contrôle de la baseline
    # ------------------------------------------------------------------

    configured_reference = config[
        "reference_evaluation"
    ]

    expected_bleu = float(
        configured_reference["bleu"]
    )

    expected_chrf = float(
        configured_reference["chrf"]
    )

    expected_ter = float(
        configured_reference["ter"]
    )

    tolerance = 0.001

    baseline_ok = (
        abs(
            transformer_metrics["bleu"]
            - expected_bleu
        )
        <= tolerance
        and
        abs(
            transformer_metrics["chrf"]
            - expected_chrf
        )
        <= tolerance
        and
        abs(
            transformer_metrics["ter"]
            - expected_ter
        )
        <= tolerance
    )

    # ------------------------------------------------------------------
    # Sauvegardes
    # ------------------------------------------------------------------

    hybrid_csv = (
        paths["output_dir"]
        / "hybrid_predictions.csv"
    )

    save_hybrid_predictions(
        output_path=hybrid_csv,
        rows=hybrid_rows,
    )

    metrics_json = (
        paths["output_dir"]
        / "hybrid_metrics.json"
    )

    save_hybrid_metrics(
        output_path=metrics_json,
        transformer_metrics=
            transformer_metrics,
        hybrid_metrics=
            hybrid_metrics,
        hybrid_result=
            hybrid_result,
        lexical_analysis=
            lexical_analysis,
    )

    length_csv = (
        paths["output_dir"]
        / "analysis_by_length.csv"
    )

    save_length_analysis(
        output_path=length_csv,
        rows=length_analysis,
    )

    # ------------------------------------------------------------------
    # Affichage général
    # ------------------------------------------------------------------

    print(
        "Campagne      :",
        config["campaign_name"],
    )

    print(
        "Dataset       :",
        config["dataset"]["name"],
    )

    print(
        "Dataset ID    :",
        config["dataset"]["version_id"],
    )

    print(
        "Split         :",
        config["dataset"]["split"],
    )

    print(
        "Entrées test  :",
        actual_count,
    )

    print(
        "Modèle ID     :",
        config["transformer"]["model_id"],
    )

    print(
        "Décodage      :",
        config["decoding"]["strategy"],
    )

    print(
        "Beam size     :",
        config["decoding"]["beam_size"],
    )

    print(
        "Length penalty:",
        config["decoding"]["length_penalty"],
    )

    print(
        "No repeat ngram:",
        config["decoding"]["no_repeat_ngram_size"],
    )

    print(
        "Max length    :",
        config["transformer"]["max_length"],
    )

    print(
        "Device        :",
        config["device"],
    )

    print()

    # ------------------------------------------------------------------
    # Alignement
    # ------------------------------------------------------------------

    print(
        "Alignement baseline :",
        f"{len(reference_rows)}/{len(entries)} entrées OK",
    )

    print()

    # ------------------------------------------------------------------
    # Couverture lexicale
    # ------------------------------------------------------------------

    print(
        "Analyse du lexique haute confiance :"
    )

    print(
        "  Entrées lexique          :",
        len(lexicon),
    )

    print(
        "  Mots isolés test         :",
        lexical_analysis[
            "total_single_words"
        ],
    )

    print(
        "  Couverts lexique         :",
        lexical_analysis[
            "total_covered"
        ],
    )

    print(
        "  Non couverts             :",
        lexical_analysis[
            "total_uncovered"
        ],
    )

    print(
        "  Couverture               :",
        f"{lexical_analysis['coverage_rate']:.2f} %",
    )

    print()

    # ------------------------------------------------------------------
    # Comparaison lexicale
    # ------------------------------------------------------------------

    print(
        "Comparaison Lexique vs Transformer :"
    )

    print(
        "  Total comparé            :",
        lexical_comparison[
            "total"
        ],
    )

    print(
        "  Exact Match Transformer  :",
        f"{lexical_comparison['transformer_exact']} "
        f"({lexical_comparison['transformer_exact_rate']:.2f} %)",
    )

    print(
        "  Exact Match Lexique      :",
        f"{lexical_comparison['lexicon_exact']} "
        f"({lexical_comparison['lexicon_exact_rate']:.2f} %)",
    )

    print(
        "  chrF moyen Transformer   :",
        f"{lexical_comparison['transformer_chrf_mean']:.4f}",
    )

    print(
        "  chrF moyen Lexique       :",
        f"{lexical_comparison['lexicon_chrf_mean']:.4f}",
    )

    print(
        "  TER moyen Transformer    :",
        f"{lexical_comparison['transformer_ter_mean']:.4f}",
    )

    print(
        "  TER moyen Lexique        :",
        f"{lexical_comparison['lexicon_ter_mean']:.4f}",
    )

    print(
        "  Lexique meilleur en chrF :",
        lexical_comparison[
            "lexicon_better_chrf"
        ],
    )

    print(
        "  Transformer meilleur     :",
        lexical_comparison[
            "transformer_better_chrf"
        ],
    )

    print(
        "  Egalité chrF             :",
        lexical_comparison[
            "equal_chrf"
        ],
    )

    print()

    # ------------------------------------------------------------------
    # Evaluation globale
    # ------------------------------------------------------------------

    print(
        "Evaluation globale KÉLOU Hybrid :"
    )

    print(
        "  Nombre total             :",
        len(hybrid_rows),
    )

    print(
        "  Route lexique            :",
        hybrid_result[
            "lexical_count"
        ],
    )

    print(
        "  Route Transformer        :",
        hybrid_result[
            "transformer_count"
        ],
    )

    print()

    print(
        "  Transformer BLEU         :",
        f"{transformer_metrics['bleu']:.4f}",
    )

    print(
        "  KÉLOU Hybrid BLEU        :",
        f"{hybrid_metrics['bleu']:.4f}",
    )

    print(
        "  Gain BLEU                :",
        f"{hybrid_metrics['bleu'] - transformer_metrics['bleu']:+.4f}",
    )

    print()

    print(
        "  Transformer chrF         :",
        f"{transformer_metrics['chrf']:.4f}",
    )

    print(
        "  KÉLOU Hybrid chrF        :",
        f"{hybrid_metrics['chrf']:.4f}",
    )

    print(
        "  Gain chrF                :",
        f"{hybrid_metrics['chrf'] - transformer_metrics['chrf']:+.4f}",
    )

    print()

    print(
        "  Transformer TER          :",
        f"{transformer_metrics['ter']:.4f}",
    )

    print(
        "  KÉLOU Hybrid TER         :",
        f"{hybrid_metrics['ter']:.4f}",
    )

    print(
        "  Réduction TER            :",
        f"{transformer_metrics['ter'] - hybrid_metrics['ter']:+.4f}",
    )

    print()

    # ------------------------------------------------------------------
    # Contrôle scientifique de la baseline
    # ------------------------------------------------------------------

    print(
        "Contrôle baseline Transformer :"
    )

    print(
        "  BLEU attendu             :",
        f"{expected_bleu:.4f}",
    )

    print(
        "  BLEU recalculé           :",
        f"{transformer_metrics['bleu']:.4f}",
    )

    print(
        "  chrF attendu             :",
        f"{expected_chrf:.4f}",
    )

    print(
        "  chrF recalculé           :",
        f"{transformer_metrics['chrf']:.4f}",
    )

    print(
        "  TER attendu              :",
        f"{expected_ter:.4f}",
    )

    print(
        "  TER recalculé            :",
        f"{transformer_metrics['ter']:.4f}",
    )

    print()

    if baseline_ok:
        print(
            "  Baseline                 : OK"
        )
    else:
        print(
            "  Baseline                 : ATTENTION - "
            "écart détecté"
        )

    print()

    # ------------------------------------------------------------------
    # Analyse par longueur
    # ------------------------------------------------------------------

    print(
        "Analyse des performances par longueur :"
    )

    for result in length_analysis:
        print()

        print(
            f"  {result['label']} "
            f"(N={result['count']})"
        )

        print(
            "    Routes lexique          :",
            result["lexicon_routes"],
        )

        print(
            "    Routes Transformer      :",
            result["transformer_routes"],
        )

        print(
            "    Transformer BLEU        :",
            f"{result['transformer_bleu']:.4f}",
        )

        print(
            "    KÉLOU Hybrid BLEU       :",
            f"{result['hybrid_bleu']:.4f}",
        )

        print(
            "    Gain BLEU               :",
            f"{result['bleu_gain']:+.4f}",
        )

        print(
            "    Transformer chrF        :",
            f"{result['transformer_chrf']:.4f}",
        )

        print(
            "    KÉLOU Hybrid chrF       :",
            f"{result['hybrid_chrf']:.4f}",
        )

        print(
            "    Gain chrF               :",
            f"{result['chrf_gain']:+.4f}",
        )

        print(
            "    Transformer TER         :",
            f"{result['transformer_ter']:.4f}",
        )

        print(
            "    KÉLOU Hybrid TER        :",
            f"{result['hybrid_ter']:.4f}",
        )

        print(
            "    Réduction TER           :",
            f"{result['ter_reduction']:+.4f}",
        )

    print()

    print(
        "CSV comparaison :",
        comparison_csv,
    )

    print(
        "CSV hybride     :",
        hybrid_csv,
    )

    print(
        "JSON métriques  :",
        metrics_json,
    )

    print(
        "CSV analyse longueur :",
        length_csv,
    )

    print()

    print(
        "Etape 10 terminée avec succès."
    )

    print("=" * 80)


if __name__ == "__main__":
    main()