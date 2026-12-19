<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dataset_versions', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->unsignedInteger('seed')->default(2026);

            $table->decimal('train_ratio', 5, 4)->default(0.8000);
            $table->decimal('validation_ratio', 5, 4)->default(0.1000);
            $table->decimal('test_ratio', 5, 4)->default(0.1000);

            $table->unsignedInteger('total_entries')->default(0);
            $table->unsignedInteger('train_count')->default(0);
            $table->unsignedInteger('validation_count')->default(0);
            $table->unsignedInteger('test_count')->default(0);

            $table->string('corpus_hash', 64)->nullable();

            $table->foreignId('generated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('generated_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dataset_versions');
    }
};