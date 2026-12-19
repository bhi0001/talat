<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translation_models', function (Blueprint $table) {
            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Identification
            |--------------------------------------------------------------------------
            */

            $table->string('name');
            $table->string('version')->nullable();
            $table->string('architecture');
            $table->string('framework')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Dataset
            |--------------------------------------------------------------------------
            */

            $table->foreignId('dataset_version_id')
                ->nullable()
                ->constrained('dataset_versions')
                ->nullOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Langues
            |--------------------------------------------------------------------------
            */

            $table->string(
                'source_language',
                50
            )->default('ar_td_latin');

            $table->string(
                'target_language',
                50
            )->default('fr');

            /*
            |--------------------------------------------------------------------------
            | État
            |--------------------------------------------------------------------------
            */

            $table->string('status')
                ->default('draft');

            $table->boolean('is_active')
                ->default(false);

            /*
            |--------------------------------------------------------------------------
            | Hyperparamètres
            |--------------------------------------------------------------------------
            */

            $table->unsignedInteger('epochs')
                ->nullable();

            $table->unsignedInteger('batch_size')
                ->nullable();

            $table->decimal(
                'learning_rate',
                12,
                10
            )->nullable();

            $table->unsignedInteger('embedding_dim')
                ->nullable();

            $table->unsignedInteger('hidden_dim')
                ->nullable();

            $table->unsignedInteger('num_layers')
                ->nullable();

            $table->unsignedInteger('num_heads')
                ->nullable();

            $table->decimal(
                'dropout',
                5,
                4
            )->nullable();

            /*
            |--------------------------------------------------------------------------
            | Métriques
            |--------------------------------------------------------------------------
            */

            $table->decimal(
                'bleu_score',
                8,
                4
            )->nullable();

            $table->decimal(
                'chrf_score',
                8,
                4
            )->nullable();

            $table->decimal(
                'ter_score',
                8,
                4
            )->nullable();

            $table->decimal(
                'training_loss',
                12,
                6
            )->nullable();

            $table->decimal(
                'validation_loss',
                12,
                6
            )->nullable();

            /*
            |--------------------------------------------------------------------------
            | Entraînement
            |--------------------------------------------------------------------------
            */

            $table->unsignedInteger(
                'training_duration_seconds'
            )->nullable();

            $table->timestamp('trained_at')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Artefacts
            |--------------------------------------------------------------------------
            */

            $table->string('model_path')
                ->nullable();

            $table->string('tokenizer_path')
                ->nullable();

            $table->string('config_path')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Reproductibilité
            |--------------------------------------------------------------------------
            */

            $table->unsignedInteger('seed')
                ->nullable();

            $table->json('hyperparameters')
                ->nullable();

            $table->json('metrics')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Documentation
            |--------------------------------------------------------------------------
            */

            $table->text('description')
                ->nullable();

            $table->text('notes')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Traçabilité
            |--------------------------------------------------------------------------
            */

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Index
            |--------------------------------------------------------------------------
            */

            $table->index('architecture');
            $table->index('status');
            $table->index('is_active');

            $table->index([
                'dataset_version_id',
                'architecture',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'translation_models'
        );
    }
};