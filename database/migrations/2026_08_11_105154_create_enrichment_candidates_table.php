<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrichment_candidates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('enrichment_batch_id')
                ->constrained('enrichment_batches')
                ->cascadeOnDelete();

            $table->string('external_reference')->nullable();

            $table->text('ar_td_latin');
            $table->text('fr');

            $table->string('domain')->nullable();
            $table->string('register')->default('general');

            $table->unsignedInteger('source_words')->default(0);
            $table->unsignedInteger('target_words')->default(0);

            $table->decimal('quality_score', 5, 2)->nullable();

            $table->boolean('is_duplicate')->default(false);

            $table->string('length_category')->nullable();

            $table->json('issues')->nullable();
            $table->json('suggestions')->nullable();

            $table->string('status')->default('pending');

            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('validated_at')->nullable();

            /*
             * Une fois accepté, le candidat pourra pointer vers
             * l'entrée définitive du corpus.
             */
            $table->foreignId('corpus_entry_id')
                ->nullable()
                ->constrained('corpus_entries')
                ->nullOnDelete();

            $table->timestamps();

            $table->index('status');
            $table->index('domain');
            $table->index('length_category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrichment_candidates');
    }
};