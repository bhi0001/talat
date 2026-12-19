<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dataset_split_entries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('dataset_version_id')
                ->constrained('dataset_versions')
                ->cascadeOnDelete();

            $table->foreignId('corpus_entry_id')
                ->constrained('corpus_entries')
                ->cascadeOnDelete();

            $table->string('split', 20);

            $table->timestamps();

            $table->unique([
                'dataset_version_id',
                'corpus_entry_id'
            ]);

            $table->index([
                'dataset_version_id',
                'split'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dataset_split_entries');
    }
};