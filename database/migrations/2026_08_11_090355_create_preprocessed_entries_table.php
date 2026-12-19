<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preprocessed_entries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('preprocessing_run_id')
                ->constrained('preprocessing_runs')
                ->cascadeOnDelete();

            $table->foreignId('corpus_entry_id')
                ->constrained('corpus_entries')
                ->cascadeOnDelete();

            $table->string('split', 20);

            $table->text('source_text');
            $table->text('target_text');

            $table->unsignedInteger('source_words')->default(0);
            $table->unsignedInteger('target_words')->default(0);

            $table->boolean('is_flagged')->default(false);
            $table->text('flag_reason')->nullable();

            $table->timestamps();

            $table->unique([
                'preprocessing_run_id',
                'corpus_entry_id',
            ]);

            $table->index([
                'preprocessing_run_id',
                'split',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preprocessed_entries');
    }
};