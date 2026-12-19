<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('preprocessed_entries', function (Blueprint $table) {
            $table->string('severity', 20)
                ->default('clean')
                ->after('is_flagged')
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('preprocessed_entries', function (Blueprint $table) {
            $table->dropIndex(['severity']);
            $table->dropColumn('severity');
        });
    }
};