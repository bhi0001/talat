<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translation_histories', function (Blueprint $table) {
            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Relations
            |--------------------------------------------------------------------------
            */

            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('translation_model_id')
                ->nullable()
                ->constrained('translation_models')
                ->nullOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Traduction
            |--------------------------------------------------------------------------
            */

            $table->text('source_text');

            $table->text('translated_text');

            /*
            |--------------------------------------------------------------------------
            | Informations du moteur
            |--------------------------------------------------------------------------
            */

            $table->string('architecture', 100)
                ->nullable();

            $table->string('tokenizer', 100)
                ->nullable();

            $table->string('decoding', 50)
                ->nullable();

            $table->unsignedInteger('beam_size')
                ->nullable();

            $table->decimal(
                'inference_duration_seconds',
                12,
                6
            )->nullable();

            $table->unsignedInteger(
                'unknown_token_count'
            )->default(0);

            /*
            |--------------------------------------------------------------------------
            | Feedback utilisateur
            |--------------------------------------------------------------------------
            */

            $table->string('rating', 20)
                ->nullable();

            $table->text('feedback')
                ->nullable();

            $table->text('suggested_translation')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Données techniques complémentaires
            |--------------------------------------------------------------------------
            */

            $table->json('metadata')
                ->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Index
            |--------------------------------------------------------------------------
            */

            $table->index('created_at');

            $table->index([
                'translation_model_id',
                'created_at',
            ]);

            $table->index([
                'user_id',
                'created_at',
            ]);

            $table->index('rating');
        });
    }


    public function down(): void
    {
        Schema::dropIfExists(
            'translation_histories'
        );
    }
};