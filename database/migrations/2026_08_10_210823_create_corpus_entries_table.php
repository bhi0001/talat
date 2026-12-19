<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('corpus_entries', function (Blueprint $table) {
    $table->id();

    $table->string('external_id')->nullable()->index();
    $table->unsignedBigInteger('idx')->nullable()->index();

    $table->text('ar_td_latin');
    $table->text('fr');

    $table->string('status')->default('pending')->index();
    $table->string('domain')->default('non_classe')->index();
    $table->string('register')->default('general')->index();

    $table->decimal('quality_score', 5, 2)->nullable()->index();

    $table->text('issues')->nullable();
    $table->text('suggestions')->nullable();

    $table->string('source')->nullable();
    $table->string('source_type')->nullable()->index();

    $table->foreignId('created_by')
        ->nullable()
        ->constrained('users')
        ->nullOnDelete();

    $table->foreignId('validated_by')
        ->nullable()
        ->constrained('users')
        ->nullOnDelete();

    $table->timestamp('validated_at')->nullable();

    $table->timestamps();

    $table->index(['status', 'domain']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('corpus_entries');
    }
};
