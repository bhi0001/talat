<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hybrid_campaigns', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->text('description')->nullable();

            $table->foreignId('dataset_version_id')
                ->constrained('dataset_versions')
                ->restrictOnDelete();

            $table->foreignId('translation_model_id')
                ->constrained('translation_models')
                ->restrictOnDelete();

            $table->string('evaluation_split', 20)
                ->default('validation');

            $table->string('status', 20)
                ->default('draft');

            $table->string('checkpoint_path');
            $table->string('checkpoint_sha256', 64)->nullable();

            $table->string('evaluation_csv_path');
            $table->string('evaluation_csv_sha256', 64)->nullable();

            $table->string('lexicon_directory');
            $table->json('lexicon_metadata')->nullable();

            $table->string('decoding', 20)->default('greedy');
            $table->unsignedInteger('beam_size')->default(5);
            $table->unsignedInteger('max_length')->default(80);

            $table->json('protocol_snapshot')->nullable();

            $table->string('output_directory')->nullable();
            $table->text('error_message')->nullable();

            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hybrid_campaigns');
    }
};