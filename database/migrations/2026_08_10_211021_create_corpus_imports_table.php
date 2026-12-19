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
        Schema::create('corpus_imports', function (Blueprint $table) {
    $table->id();

    $table->foreignId('user_id')
        ->nullable()
        ->constrained()
        ->nullOnDelete();

    $table->string('filename');
    $table->string('stored_path')->nullable();

    $table->unsignedInteger('total_rows')->default(0);
    $table->unsignedInteger('imported_rows')->default(0);
    $table->unsignedInteger('duplicate_rows')->default(0);
    $table->unsignedInteger('rejected_rows')->default(0);

    $table->string('status')->default('pending');

    $table->text('error_message')->nullable();

    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('corpus_imports');
    }
};
