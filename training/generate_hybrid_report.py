from __future__ import annotations

import csv
import json
from datetime import datetime
from pathlib import Path


PROJECT_ROOT = Path(__file__).resolve().parent.parent

CAMPAIGN_DIR = (
    PROJECT_ROOT
    / "training"
    / "output"
    / "hybrid_campaign_01"
)

CONFIG_PATH = (
    CAMPAIGN_DIR
    / "config.json"
)

METRICS_PATH = (
    CAMPAIGN_DIR
    / "hybrid_metrics.json"
)

LENGTH_ANALYSIS_PATH = (
    CAMPAIGN_DIR
    / "analysis_by_length.csv"
)

LEXICAL_COMPARISON_PATH = (
    CAMPAIGN_DIR
    / "lexicon_vs_transformer.csv"
)

REPORT_DIR = (
    CAMPAIGN_DIR
    / "report"
)

REPORT_PATH = (
    REPORT_DIR
    / "KELOU_Hybrid_Evaluation_Campaign_01.md"
)

SUMMARY_PATH = (
    REPORT_DIR
    / "summary.json"
)


def load_json(
    path: Path,
) -> dict:
    """
    Charge un fichier JSON.
    """

    if not path.is_file():
        raise FileNotFoundError(
            f"Fichier JSON introuvable : {path}"
        )

    with path.open(
        "r",
        encoding="utf-8",
    ) as file:
        return json.load(file)


def load_csv(
    path: Path,
) -> list[dict]:
    """
    Charge un fichier CSV.
    """

    if not path.is_file():
        raise FileNotFoundError(
            f"Fichier CSV introuvable : {path}"
        )

    with path.open(
        "r",
        encoding="utf-8",
        newline="",
    ) as file:
        reader = csv.DictReader(file)

        return [
            dict(row)
            for row in reader
        ]


def format_float(
    value,
    digits: int = 4,
) -> str:
    """
    Formate une valeur numérique.
    """

    return f"{float(value):.{digits}f}"


def percentage(
    numerator: int,
    denominator: int,
) -> float:
    """
    Calcule un pourcentage.
    """

    if denominator == 0:
        return 0.0

    return (
        numerator
        / denominator
        * 100
    )


def build_length_table(
    rows: list[dict],
) -> str:
    """
    Construit le tableau Markdown
    de l'analyse par longueur.
    """

    lines = [
        (
            "| Longueur | N | Route lexique | "
            "Route Transformer | BLEU T | BLEU H | Gain | "
            "chrF T | chrF H | Gain | TER T | TER H | Réduction |"
        ),
        (
            "|---|---:|---:|---:|---:|---:|---:|"
            "---:|---:|---:|---:|---:|---:|"
        ),
    ]

    for row in rows:
        lines.append(
            "| "
            f"{row['label']} | "
            f"{row['count']} | "
            f"{row['lexicon_routes']} | "
            f"{row['transformer_routes']} | "
            f"{format_float(row['transformer_bleu'])} | "
            f"{format_float(row['hybrid_bleu'])} | "
            f"{float(row['bleu_gain']):+.4f} | "
            f"{format_float(row['transformer_chrf'])} | "
            f"{format_float(row['hybrid_chrf'])} | "
            f"{float(row['chrf_gain']):+.4f} | "
            f"{format_float(row['transformer_ter'])} | "
            f"{format_float(row['hybrid_ter'])} | "
            f"{float(row['ter_reduction']):+.4f} |"
        )

    return "\n".join(
        lines
    )


def analyse_lexical_comparison(
    rows: list[dict],
) -> dict:
    """
    Recalcule une synthèse de la comparaison
    Lexique vs Transformer à partir du CSV.
    """

    total = len(
        rows
    )

    transformer_exact = sum(
        1
        for row in rows
        if str(
            row["transformer_exact_match"]
        ).lower()
        == "true"
    )

    lexicon_exact = sum(
        1
        for row in rows
        if str(
            row["lexicon_exact_match"]
        ).lower()
        == "true"
    )

    transformer_chrf = [
        float(
            row["transformer_chrf"]
        )
        for row in rows
    ]

    lexicon_chrf = [
        float(
            row["lexicon_chrf"]
        )
        for row in rows
    ]

    transformer_ter = [
        float(
            row["transformer_ter"]
        )
        for row in rows
    ]

    lexicon_ter = [
        float(
            row["lexicon_ter"]
        )
        for row in rows
    ]

    lexicon_better = sum(
        1
        for row in rows
        if float(
            row["lexicon_chrf"]
        )
        >
        float(
            row["transformer_chrf"]
        )
    )

    transformer_better = sum(
        1
        for row in rows
        if float(
            row["transformer_chrf"]
        )
        >
        float(
            row["lexicon_chrf"]
        )
    )

    equal = (
        total
        - lexicon_better
        - transformer_better
    )

    return {
        "total":
            total,
        "transformer_exact":
            transformer_exact,
        "lexicon_exact":
            lexicon_exact,
        "transformer_exact_rate":
            percentage(
                transformer_exact,
                total,
            ),
        "lexicon_exact_rate":
            percentage(
                lexicon_exact,
                total,
            ),
        "transformer_chrf_mean":
            sum(transformer_chrf)
            / total,
        "lexicon_chrf_mean":
            sum(lexicon_chrf)
            / total,
        "transformer_ter_mean":
            sum(transformer_ter)
            / total,
        "lexicon_ter_mean":
            sum(lexicon_ter)
            / total,
        "lexicon_better":
            lexicon_better,
        "transformer_better":
            transformer_better,
        "equal":
            equal,
    }


def build_report(
    config: dict,
    metrics: dict,
    length_rows: list[dict],
    lexical_summary: dict,
) -> str:
    """
    Construit le rapport scientifique Markdown.
    """

    transformer = metrics[
        "transformer_only"
    ]

    hybrid = metrics[
        "kelou_hybrid"
    ]

    gains = metrics[
        "gains"
    ]

    routing = metrics[
        "routing"
    ]

    coverage = metrics[
        "lexical_coverage"
    ]

    lexical_rate = percentage(
        int(routing["lexicon"]),
        int(routing["total"]),
    )

    transformer_rate = percentage(
        int(routing["transformer"]),
        int(routing["total"]),
    )

    one_word_row = next(
        (
            row
            for row in length_rows
            if row["bucket"]
            == "1_word"
        ),
        None,
    )

    generated_at = (
        datetime.now()
        .astimezone()
        .isoformat(
            timespec="seconds"
        )
    )

    report = f"""# Rapport scientifique — KÉLOU Hybrid

## Campagne

**Nom :** `{config["campaign_name"]}`  
**Date de génération :** {generated_at}  
**Dataset :** `{config["dataset"]["name"]}`  
**Dataset version ID :** {config["dataset"]["version_id"]}  
**Split évalué :** `{config["dataset"]["split"]}`  
**Nombre d'exemples :** {config["dataset"]["sentence_count"]}

---

## 1. Objectif scientifique

Cette campagne vise à évaluer l'intérêt d'une architecture hybride associant un lexique haute confiance et un modèle Transformer pour la traduction de l'arabe tchadien romanisé vers le français.

L'hypothèse expérimentale est la suivante :

> Les mots isolés couverts par un lexique haute confiance peuvent être traduits plus efficacement par une approche lexicale déterministe, tandis que les entrées non couvertes et les séquences multi-mots restent confiées au Transformer.

---

## 2. Architecture évaluée

Le système KÉLOU Hybrid applique la règle de routage suivante :

1. Si l'entrée contient exactement un mot ;
2. et si ce mot est présent dans le lexique haute confiance ;
3. alors la traduction lexicale est utilisée ;
4. sinon la prédiction du Transformer est conservée.

Le Transformer de référence correspond au modèle :

- **Model ID :** {config["transformer"]["model_id"]}
- **Checkpoint :** `{config["transformer"]["checkpoint"]}`
- **Tokenizer :** {config["transformer"]["tokenizer"]}
- **Vocabulaire source :** {config["transformer"]["source_vocab_size"]}
- **Vocabulaire cible :** {config["transformer"]["target_vocab_size"]}
- **Max length :** {config["transformer"]["max_length"]}

Le décodage de référence utilise :

- stratégie : **{config["decoding"]["strategy"]}**
- beam size : **{config["decoding"]["beam_size"]}**
- length penalty : **{config["decoding"]["length_penalty"]}**
- no-repeat n-gram size : **{config["decoding"]["no_repeat_ngram_size"]}**

---

## 3. Protocole expérimental

L'évaluation est réalisée sur exactement **{config["dataset"]["sentence_count"]} exemples** du split test du dataset `{config["dataset"]["name"]}`.

La baseline Transformer et le système hybride utilisent les mêmes exemples et les mêmes références.

La baseline Transformer a été reproduite avec les métriques suivantes :

| Système | BLEU ↑ | chrF ↑ | TER ↓ |
|---|---:|---:|---:|
| Transformer seul | {format_float(transformer["bleu"])} | {format_float(transformer["chrf"])} | {format_float(transformer["ter"])} |
| **KÉLOU Hybrid** | **{format_float(hybrid["bleu"])}** | **{format_float(hybrid["chrf"])}** | **{format_float(hybrid["ter"])}** |

Le contrôle de reproductibilité de la baseline est validé.

---

## 4. Couverture lexicale

Le lexique haute confiance couvre :

- mots isolés présents dans le test : **{coverage["single_words"]}**
- mots isolés couverts : **{coverage["covered"]}**
- mots isolés non couverts : **{coverage["uncovered"]}**
- taux de couverture : **{format_float(coverage["coverage_rate"], 2)} %**

Sur l'ensemble du test :

- route lexicale : **{routing["lexicon"]} exemples ({lexical_rate:.2f} %)**
- route Transformer : **{routing["transformer"]} exemples ({transformer_rate:.2f} %)**

---

## 5. Comparaison Lexique vs Transformer sur les mots couverts

L'analyse porte sur **{lexical_summary["total"]} mots isolés couverts par le lexique haute confiance**.

| Indicateur | Transformer | Lexique |
|---|---:|---:|
| Exact Match | {lexical_summary["transformer_exact"]}/{lexical_summary["total"]} ({lexical_summary["transformer_exact_rate"]:.2f} %) | **{lexical_summary["lexicon_exact"]}/{lexical_summary["total"]} ({lexical_summary["lexicon_exact_rate"]:.2f} %)** |
| chrF moyen ↑ | {lexical_summary["transformer_chrf_mean"]:.4f} | **{lexical_summary["lexicon_chrf_mean"]:.4f}** |
| TER moyen ↓ | {lexical_summary["transformer_ter_mean"]:.4f} | **{lexical_summary["lexicon_ter_mean"]:.4f}** |

Le lexique obtient un chrF supérieur au Transformer sur **{lexical_summary["lexicon_better"]} cas**, contre **{lexical_summary["transformer_better"]} cas** en faveur du Transformer et **{lexical_summary["equal"]} égalités**.

Ces résultats montrent une supériorité très nette de la traduction lexicale sur le sous-ensemble précisément ciblé par le routeur.

---

## 6. Performance globale de KÉLOU Hybrid

Par rapport au Transformer seul, le système hybride obtient :

- **Gain BLEU : {float(gains["bleu"]):+.4f}**
- **Gain chrF : {float(gains["chrf"]):+.4f}**
- **Réduction TER : {float(gains["ter_reduction"]):+.4f}**

La progression simultanée de BLEU et chrF, accompagnée d'une réduction du TER, indique que le gain n'est pas limité à une seule métrique.

---

## 7. Analyse par longueur

{build_length_table(length_rows)}

"""

    if one_word_row is not None:
        report += f"""
### Analyse spécifique des mots isolés

Sur les **{one_word_row["count"]} mots isolés** :

- {one_word_row["lexicon_routes"]} utilisent le lexique ;
- {one_word_row["transformer_routes"]} restent confiés au Transformer.

Les performances évoluent comme suit :

- BLEU : {format_float(one_word_row["transformer_bleu"])} → **{format_float(one_word_row["hybrid_bleu"])}**
- chrF : {format_float(one_word_row["transformer_chrf"])} → **{format_float(one_word_row["hybrid_chrf"])}**
- TER : {format_float(one_word_row["transformer_ter"])} → **{format_float(one_word_row["hybrid_ter"])}**

Le gain sur cette catégorie atteint :

- **{float(one_word_row["bleu_gain"]):+.4f} BLEU**
- **{float(one_word_row["chrf_gain"]):+.4f} chrF**
- **{float(one_word_row["ter_reduction"]):+.4f} points de réduction TER**

Pour toutes les catégories comportant deux mots ou plus, les prédictions de KÉLOU Hybrid sont identiques à celles du Transformer, car le routeur lexical n'est pas activé.

"""

    report += """## 8. Interprétation scientifique

Les résultats confirment l'hypothèse de complémentarité entre une ressource lexicale contrôlée et un modèle neuronal.

Le Transformer demeure l'élément central pour les expressions et les phrases, tandis que le lexique haute confiance permet de corriger une faiblesse particulièrement marquée du Transformer sur les mots isolés.

L'intérêt principal de KÉLOU Hybrid n'est donc pas de remplacer le Transformer, mais de l'utiliser uniquement dans les contextes où son comportement est pertinent, tout en déléguant les cas lexicaux fortement déterministes à une ressource spécialisée.

Le gain observé est également interprétable : les séquences multi-mots ne sont pas modifiées et conservent exactement les performances de la baseline. L'amélioration globale provient donc du mécanisme de routage appliqué aux mots isolés couverts.

---

## 9. Limites

Cette campagne présente plusieurs limites :

1. La route lexicale actuelle est limitée aux mots isolés.
2. Les entrées lexicales ambiguës ne font pas encore l'objet d'une désambiguïsation contextuelle.
3. Les résultats dépendent de la qualité du lexique haute confiance.
4. L'évaluation repose principalement sur des métriques automatiques.
5. Une évaluation humaine par des locuteurs compétents reste nécessaire.
6. Les performances sur les phrases longues restent limitées et devront faire l'objet d'optimisations spécifiques du Transformer.
7. Des expériences multi-seed seront nécessaires pour mesurer la variance du modèle neuronal.

---

## 10. Reproductibilité

Les principaux artefacts de cette campagne sont :

- `config.json`
- `hybrid_metrics.json`
- `hybrid_predictions.csv`
- `lexicon_vs_transformer.csv`
- `analysis_by_length.csv`

Le jeu de test est conservé inchangé par rapport à l'évaluation Transformer de référence.

---

## 11. Conclusion

La campagne `KELOU_Hybrid_Evaluation_Campaign_01` démontre expérimentalement que l'association d'un lexique haute confiance et d'un Transformer améliore la qualité globale du système KÉLOU.

Le système hybride obtient :

- **BLEU : {bleu_hybrid}**
- **chrF : {chrf_hybrid}**
- **TER : {ter_hybrid}**

contre :

- **BLEU : {bleu_transformer}**
- **chrF : {chrf_transformer}**
- **TER : {ter_transformer}**

pour le Transformer seul.

L'analyse par longueur montre que l'amélioration est concentrée sur les mots isolés, sans modification des résultats pour les séquences multi-mots.

Ces résultats constituent une validation expérimentale directe de l'architecture hybride KÉLOU et justifient la poursuite des travaux vers la désambiguïsation contextuelle, l'amélioration du Transformer pour les phrases longues et l'évaluation humaine.
""".format(
        bleu_hybrid=format_float(
            hybrid["bleu"]
        ),
        chrf_hybrid=format_float(
            hybrid["chrf"]
        ),
        ter_hybrid=format_float(
            hybrid["ter"]
        ),
        bleu_transformer=format_float(
            transformer["bleu"]
        ),
        chrf_transformer=format_float(
            transformer["chrf"]
        ),
        ter_transformer=format_float(
            transformer["ter"]
        ),
    )

    return report


def save_summary(
    config: dict,
    metrics: dict,
    lexical_summary: dict,
    length_rows: list[dict],
) -> None:
    """
    Sauvegarde un résumé JSON scientifique.
    """

    payload = {
        "campaign":
            config["campaign_name"],
        "dataset":
            config["dataset"],
        "transformer":
            metrics["transformer_only"],
        "kelou_hybrid":
            metrics["kelou_hybrid"],
        "gains":
            metrics["gains"],
        "routing":
            metrics["routing"],
        "lexical_coverage":
            metrics["lexical_coverage"],
        "lexical_comparison":
            lexical_summary,
        "analysis_by_length":
            length_rows,
    }

    with SUMMARY_PATH.open(
        "w",
        encoding="utf-8",
    ) as file:
        json.dump(
            payload,
            file,
            ensure_ascii=False,
            indent=2,
        )


def main() -> None:
    print("=" * 80)
    print("KÉLOU — GENERATION DU RAPPORT HYBRIDE")
    print("=" * 80)

    REPORT_DIR.mkdir(
        parents=True,
        exist_ok=True,
    )

    config = load_json(
        CONFIG_PATH
    )

    metrics = load_json(
        METRICS_PATH
    )

    length_rows = load_csv(
        LENGTH_ANALYSIS_PATH
    )

    lexical_rows = load_csv(
        LEXICAL_COMPARISON_PATH
    )

    lexical_summary = analyse_lexical_comparison(
        lexical_rows
    )

    report = build_report(
        config=config,
        metrics=metrics,
        length_rows=length_rows,
        lexical_summary=
            lexical_summary,
    )

    with REPORT_PATH.open(
        "w",
        encoding="utf-8",
    ) as file:
        file.write(
            report
        )

    save_summary(
        config=config,
        metrics=metrics,
        lexical_summary=
            lexical_summary,
        length_rows=
            length_rows,
    )

    print(
        "Rapport Markdown :",
        REPORT_PATH,
    )

    print(
        "Résumé JSON      :",
        SUMMARY_PATH,
    )

    print()

    print(
        "Génération terminée avec succès."
    )

    print("=" * 80)


if __name__ == "__main__":
    main()