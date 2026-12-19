<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute l'identité canonique d'une paire linguistique.
     *
     * La colonne reste nullable pendant cette première migration.
     * Nous allons ensuite calculer le hash des 11 165 entrées
     * existantes avant d'ajouter la contrainte UNIQUE.
     */
    public function up(): void
    {
        Schema::table('corpus_entries', function (Blueprint $table) {
            $table->string('pair_hash', 64)
                ->nullable()
                ->after('fr')
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('corpus_entries', function (Blueprint $table) {
            $table->dropIndex(['pair_hash']);
            $table->dropColumn('pair_hash');
        });
    }
};