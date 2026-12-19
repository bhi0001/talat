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
        Schema::table('corpus_submissions', function (Blueprint $table) {
            $table->string('conflict_resolution')
                ->default('unresolved')
                ->index()
                ->after('source_conflict');

            $table->text('conflict_resolution_reason')
                ->nullable()
                ->after('conflict_resolution');

            $table->timestamp('conflict_resolved_at')
                ->nullable()
                ->after('conflict_resolution_reason');

            $table->foreignId('conflict_resolved_by')
                ->nullable()
                ->after('conflict_resolved_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('corpus_submissions', function (Blueprint $table) {
            $table->dropForeign([
                'conflict_resolved_by',
            ]);

            $table->dropColumn([
                'conflict_resolution',
                'conflict_resolution_reason',
                'conflict_resolved_at',
                'conflict_resolved_by',
            ]);
        });
    }
};