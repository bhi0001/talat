<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Migration historique conservée volontairement vide
        |--------------------------------------------------------------------------
        |
        | Toutes les colonnes prévues initialement dans cette migration
        | sont déjà créées dans :
        |
        | 2026_08_12_134758_create_translation_models_table.php
        |
        | Cette migration reste présente uniquement afin de préserver
        | l'historique des migrations déjà exécutées sur les bases existantes.
        |
        | Elle ne doit plus modifier la table translation_models, afin d'éviter
        | les erreurs de duplication de colonnes lors des tests SQLite en mémoire
        | ou lors d'une nouvelle installation de l'application.
        |
        */
    }

    public function down(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Aucun rollback spécifique
        |--------------------------------------------------------------------------
        |
        | Cette migration ne crée désormais aucune colonne, aucun index
        | et aucune contrainte.
        |
        */
    }
};