<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corpus_sources', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('source_type')->default('external_text');

            $table->string('language')->default('ar_td_latin');
            $table->string('domain')->nullable();

            $table->string('publisher')->nullable();
            $table->string('author')->nullable();

            $table->text('source_url')->nullable();

            $table->string('license_name')->nullable();
            $table->text('license_url')->nullable();
            $table->text('license_notes')->nullable();

            $table->boolean('redistribution_allowed')->default(false);

            $table->text('description')->nullable();

            $table->string('status')->default('active');

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('corpus_sources');
    }
};