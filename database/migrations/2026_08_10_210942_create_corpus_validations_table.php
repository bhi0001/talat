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
       Schema::create('corpus_validations', function (Blueprint $table) {
    $table->id();

    $table->foreignId('corpus_entry_id')
        ->constrained()
        ->cascadeOnDelete();

    $table->foreignId('user_id')
        ->nullable()
        ->constrained()
        ->nullOnDelete();

    $table->string('decision');
    $table->decimal('score', 5, 2)->nullable();
    $table->text('comment')->nullable();

    $table->text('previous_ar_td_latin')->nullable();
    $table->text('previous_fr')->nullable();

    $table->text('new_ar_td_latin')->nullable();
    $table->text('new_fr')->nullable();

    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('corpus_validations');
    }
};
