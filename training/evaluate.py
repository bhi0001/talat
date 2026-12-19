from sacrebleu.metrics import (
    BLEU,
    CHRF,
    TER,
)


def compute_translation_metrics(
    hypotheses,
    references,
):
    if len(hypotheses) != len(
        references
    ):
        raise ValueError(
            "Le nombre d'hypothèses "
            "et de références diffère."
        )

    if not hypotheses:
        return {
            "bleu": 0.0,
            "chrf": 0.0,
            "ter": 0.0,
        }

    bleu_metric = BLEU()

    chrf_metric = CHRF()

    ter_metric = TER()

    reference_streams = [
        references
    ]

    bleu = bleu_metric.corpus_score(
        hypotheses,
        reference_streams,
    )

    chrf = chrf_metric.corpus_score(
        hypotheses,
        reference_streams,
    )

    ter = ter_metric.corpus_score(
        hypotheses,
        reference_streams,
    )

    return {
        "bleu":
            round(
                float(bleu.score),
                4,
            ),

        "chrf":
            round(
                float(chrf.score),
                4,
            ),

        "ter":
            round(
                float(ter.score),
                4,
            ),
    }