<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(
            'translation_models',
            function (Blueprint $table) {

                $table->foreignId(
                    'experimental_campaign_id'
                )
                    ->nullable()
                    ->after('dataset_version_id')
                    ->constrained(
                        'experimental_campaigns'
                    )
                    ->nullOnDelete();

                $table->index([
                    'experimental_campaign_id',
                    'status',
                ]);
            }
        );
    }

    public function down(): void
    {
        Schema::table(
            'translation_models',
            function (Blueprint $table) {

                $table->dropForeign([
                    'experimental_campaign_id',
                ]);

                $table->dropIndex([
                    'experimental_campaign_id',
                    'status',
                ]);

                $table->dropColumn(
                    'experimental_campaign_id'
                );
            }
        );
    }
};