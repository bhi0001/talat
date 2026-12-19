<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('corpus_entries', function (Blueprint $table) {
            $table->unique(
                'pair_hash',
                'corpus_entries_pair_hash_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('corpus_entries', function (Blueprint $table) {
            $table->dropUnique(
                'corpus_entries_pair_hash_unique'
            );
        });
    }
};