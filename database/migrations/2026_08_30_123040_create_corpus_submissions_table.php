<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corpus_submissions', function (Blueprint $table) {
            $table->id();

            // -------------------------------------------------------------
            // CONTENU LINGUISTIQUE
            // -------------------------------------------------------------

            $table->text('source');
            $table->text('target_fr');

            $table->string('source_normalized')->index();
            $table->string('pair_hash', 64)->nullable()->index();

            // -------------------------------------------------------------
            // TYPE DE DONNÉE
            // -------------------------------------------------------------

            $table->string('entry_type')->default('auto')->index();

            // Valeurs prévues :
            // auto
            // single_word
            // short_sentence
            // medium_sentence
            // long_sentence

            // -------------------------------------------------------------
            // INFORMATIONS LINGUISTIQUES
            // -------------------------------------------------------------

            $table->string('domain')->nullable()->index();
            $table->string('register')->nullable();
            $table->text('notes')->nullable();

            // -------------------------------------------------------------
            // PROVENANCE
            // -------------------------------------------------------------

            $table->string('source_origin')->nullable();
            $table->string('reference_origin')->nullable();

            $table->string('collector')->nullable();
            $table->string('validator')->nullable();

            // -------------------------------------------------------------
            // WORKFLOW DE VALIDATION
            // -------------------------------------------------------------

            $table->string('status')
                ->default('draft')
                ->index();

            // draft
            // pending
            // validated
            // rejected
            // imported

            $table->text('rejection_reason')->nullable();

            $table->timestamp('validated_at')->nullable();
            $table->timestamp('imported_at')->nullable();

            // -------------------------------------------------------------
            // CONTRÔLES AUTOMATIQUES
            // -------------------------------------------------------------

            $table->boolean('duplicate_exact')->default(false);
            $table->boolean('source_conflict')->default(false);

            $table->unsignedInteger('source_word_count')
                ->nullable();

            // -------------------------------------------------------------
            // PROTECTION SCIENTIFIQUE
            // -------------------------------------------------------------

            $table->boolean('eligible_for_training')
                ->default(true)
                ->index();

            $table->boolean('is_independent_evaluation')
                ->default(false)
                ->index();

            $table->string('campaign_code')->nullable()->index();

            // -------------------------------------------------------------
            // TRAÇABILITÉ
            // -------------------------------------------------------------

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('corpus_submissions');
    }
};