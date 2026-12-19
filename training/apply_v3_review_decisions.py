import argparse
import csv
from pathlib import Path


# ============================================================
# DÉCISIONS HUMAINES VALIDÉES
# ============================================================

DECISIONS = {

    # --------------------------------------------------------
    # Corrections typographiques certaines
    # --------------------------------------------------------

    "9": {
        "decision": "correct",
        "target": "intercéder pour quelqu'un",
        "comment": "Correction de l'espacement.",
    },

    "32": {
        "decision": "correct",
        "target": "sans aucun doute",
        "comment": "Correction de l'espacement.",
    },

    "118": {
        "decision": "correct",
        "target": "faire cultiver",
        "comment": "Correction de l'espacement.",
    },

    # --------------------------------------------------------
    # Équivalences / normalisations suffisamment sûres
    # --------------------------------------------------------

    "20": {
        "decision": "normalize",
        "target": "merci pour cette explication",
        "comment": "Paraphrases françaises équivalentes.",
    },

    "42": {
        "decision": "normalize",
        "target": "urine",
        "comment": "Variation limitée à l'article.",
    },

    "44": {
        "decision": "correct",
        "target": "grandes hyènes tachetées",
        "comment": (
            "Suppression du point parasite "
            "et correction de l'espacement."
        ),
    },

    "90": {
        "decision": "correct",
        "target": "mil grillé",
        "comment": "Suppression du point parasite.",
    },

    "108": {
        "decision": "normalize",
        "target": "avez-vous apporté tous les documents requis",
        "comment": "Paraphrases françaises équivalentes.",
    },

    "111": {
        "decision": "normalize",
        "target": "pouvez-vous réduire un peu le prix",
        "comment": "Paraphrases françaises équivalentes.",
    },

    "155": {
        "decision": "normalize",
        "target": "quel est le montant total",
        "comment": "Paraphrases françaises équivalentes.",
    },

    "156": {
        "decision": "normalize",
        "target": "quelle est la durée de remboursement du prêt",
        "comment": "Normalisation terminologique.",
    },

    "215": {
        "decision": "normalize",
        "target": (
            "nous sommes à votre service et "
            "nous vous souhaitons beaucoup de succès"
        ),
        "comment": "Paraphrases françaises équivalentes.",
    },
}


# ============================================================
# GROUPES À CONSERVER POUR RÉVISION HUMAINE
# ============================================================

REVIEW_GROUPS = {

    "6": (
        "Différence de registre : toi / vous."
    ),

    "19": (
        "Différence singulier/pluriel : "
        "ce conseil / vos conseils."
    ),

    "22": (
        "Professionnalisme et respect "
        "ne sont pas strictement équivalents."
    ),

    "56": (
        "Une traduction semble incomplète ; "
        "révision sémantique nécessaire."
    ),

    "94": (
        "Admis et pris en charge sont proches "
        "mais pas strictement identiques."
    ),

    "114": (
        "Différence grammaticale : "
        "nom garde / verbe garder."
    ),

    "125": (
        "Différence grammaticale : "
        "nom rêve / verbe rêver."
    ),

    "132": (
        "Variation morphologique "
        "singulier/pluriel."
    ),

    "136": (
        "Variation morphologique "
        "singulier/pluriel."
    ),

    "198": (
        "Foulard et mouchoir de tête "
        "nécessitent validation linguistique."
    ),

    "199": (
        "Variation grammaticale : "
        "contredit / qui contredit."
    ),

    "209": (
        "Identifier et confirmer la cause "
        "ne sont pas strictement identiques."
    ),

    "234": (
        "Différence grammaticale : "
        "nom voyage / verbe voyager."
    ),

    "257": (
        "Différence grammaticale : "
        "nom demande / verbe demander."
    ),
}


def main():

    parser = argparse.ArgumentParser(
        description=(
            "KÉLOU — applique les décisions humaines "
            "validées au fichier de préparation V3."
        )
    )

    parser.add_argument(
        "--input",
        type=Path,
        default=Path(
            "training/output/"
            "dataset_v3_conflict_decisions.csv"
        ),
    )

    parser.add_argument(
        "--output",
        type=Path,
        default=Path(
            "training/output/"
            "dataset_v3_reviewed_decisions.csv"
        ),
    )

    args = parser.parse_args()

    if not args.input.exists():
        raise FileNotFoundError(
            f"Fichier introuvable : {args.input}"
        )

    with args.input.open(
        "r",
        encoding="utf-8-sig",
        newline="",
    ) as file:

        reader = csv.DictReader(file)

        rows = list(reader)

        original_fieldnames = (
            reader.fieldnames or []
        )

    if not rows:
        raise RuntimeError(
            "Le fichier d'entrée est vide."
        )

    # --------------------------------------------------------
    # Garantir la présence des colonnes
    # --------------------------------------------------------

    required_fields = [
        "human_decision",
        "human_target",
        "human_comment",
    ]

    fieldnames = list(
        original_fieldnames
    )

    for field in required_fields:

        if field not in fieldnames:
            fieldnames.append(field)

    # --------------------------------------------------------
    # Application des décisions
    # --------------------------------------------------------

    validated_groups = set()
    review_groups_found = set()

    updated_rows = []

    for row in rows:

        group_id = str(
            row["group_id"]
        )

        # Décision humaine validée
        if group_id in DECISIONS:

            decision = DECISIONS[
                group_id
            ]

            row["human_decision"] = (
                decision["decision"]
            )

            row["human_target"] = (
                decision["target"]
            )

            row["human_comment"] = (
                decision["comment"]
            )

            validated_groups.add(
                group_id
            )

        # Cas à laisser en révision
        elif group_id in REVIEW_GROUPS:

            row["human_decision"] = (
                "review"
            )

            row["human_target"] = ""

            row["human_comment"] = (
                REVIEW_GROUPS[
                    group_id
                ]
            )

            review_groups_found.add(
                group_id
            )

        updated_rows.append(
            row
        )

    # --------------------------------------------------------
    # Vérification
    # --------------------------------------------------------

    missing_validated = (
        set(DECISIONS)
        - validated_groups
    )

    missing_review = (
        set(REVIEW_GROUPS)
        - review_groups_found
    )

    if missing_validated:

        print(
            "ATTENTION — décisions introuvables :",
            sorted(
                missing_validated,
                key=int,
            ),
        )

    if missing_review:

        print(
            "ATTENTION — groupes de révision "
            "introuvables :",
            sorted(
                missing_review,
                key=int,
            ),
        )

    # --------------------------------------------------------
    # Sauvegarde
    # --------------------------------------------------------

    args.output.parent.mkdir(
        parents=True,
        exist_ok=True,
    )

    with args.output.open(
        "w",
        encoding="utf-8-sig",
        newline="",
    ) as file:

        writer = csv.DictWriter(
            file,
            fieldnames=fieldnames,
        )

        writer.writeheader()

        writer.writerows(
            updated_rows
        )

    # --------------------------------------------------------
    # Statistiques par groupes
    # --------------------------------------------------------

    all_groups = {
        str(row["group_id"])
        for row in updated_rows
    }

    auto_safe_groups = {
        str(row["group_id"])
        for row in updated_rows
        if row.get(
            "v3_group_decision"
        ) == "auto_safe"
    }

    human_validated_groups = {
        str(row["group_id"])
        for row in updated_rows
        if row.get(
            "human_decision"
        ) in {
            "correct",
            "normalize",
            "keep",
        }
    }

    pending_review_groups = {
        str(row["group_id"])
        for row in updated_rows
        if row.get(
            "human_decision"
        ) == "review"
    }

    unresolved_groups = (
        all_groups
        - auto_safe_groups
        - human_validated_groups
        - pending_review_groups
    )

    print("=" * 76)
    print(
        "KÉLOU — APPLICATION DES DÉCISIONS V3"
    )
    print("=" * 76)

    print(
        f"Groupes totaux              : "
        f"{len(all_groups)}"
    )

    print(
        f"Auto-safe                   : "
        f"{len(auto_safe_groups)}"
    )

    print(
        f"Validés humainement         : "
        f"{len(human_validated_groups)}"
    )

    print(
        f"Révision explicitement requise : "
        f"{len(pending_review_groups)}"
    )

    print(
        f"Autres groupes non résolus  : "
        f"{len(unresolved_groups)}"
    )

    print(
        f"Fichier généré              : "
        f"{args.output}"
    )

    print("=" * 76)

    print()
    print(
        "IMPORTANT : aucune modification "
        "de SQLite n'a été effectuée."
    )


if __name__ == "__main__":
    main()