<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hybrid_campaign_results', function (Blueprint $table) {
            $table->id();

            $table->foreignId('hybrid_campaign_id')
                ->constrained('hybrid_campaigns')
                ->cascadeOnDelete();

            $table->string('configuration', 20);

            $table->decimal('bleu_score', 10, 4)->nullable();
            $table->decimal('chrf_score', 10, 4)->nullable();
            $table->decimal('ter_score', 10, 4)->nullable();

            $table->unsignedInteger('exact_matches')->nullable();
            $table->decimal('exact_match_percent', 8, 4)->nullable();

            $table->unsignedInteger('lexicon_entries')->nullable();
            $table->unsignedInteger('matched_sentences')->nullable();
            $table->unsignedInteger('fallback_sentences')->nullable();
            $table->decimal('coverage_percent', 8, 4)->nullable();

            $table->json('metrics')->nullable();

            $table->timestamps();

            $table->unique([
                'hybrid_campaign_id',
                'configuration',
            ], 'hybrid_campaign_configuration_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hybrid_campaign_results');
    }
};