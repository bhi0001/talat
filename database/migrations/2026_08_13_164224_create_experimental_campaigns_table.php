<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'experimental_campaigns',
            function (Blueprint $table) {

                $table->id();

                $table->string('name');

                $table->foreignId(
                    'dataset_version_id'
                )
                    ->constrained('dataset_versions')
                    ->cascadeOnDelete();

                $table->unsignedInteger(
                    'epochs'
                )->default(10);

                $table->unsignedInteger(
                    'batch_size'
                )->default(32);

                $table->decimal(
                    'learning_rate',
                    12,
                    10
                )->default(0.0001);

                $table->unsignedInteger(
                    'embedding_dim'
                )->default(256);

                $table->unsignedInteger(
                    'hidden_dim'
                )->default(512);

                $table->unsignedInteger(
                    'num_layers'
                )->default(2);

                $table->unsignedInteger(
                    'num_heads'
                )->default(8);

                $table->decimal(
                    'dropout',
                    5,
                    4
                )->default(0.10);

                $table->unsignedInteger(
                    'seed'
                )->default(2026);

                $table->string(
                    'status'
                )->default('draft');

                $table->text(
                    'description'
                )->nullable();

                $table->foreignId(
                    'created_by'
                )
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->timestamps();
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'experimental_campaigns'
        );
    }
};