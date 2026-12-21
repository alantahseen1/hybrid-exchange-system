<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes only: no column and no data changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->index('created_at');
        });

        Schema::table('trade_requests', function (Blueprint $table) {
            $table->index('created_at');
            $table->index(['status', 'created_at']);
        });

        Schema::table('exchange_rates', function (Blueprint $table) {
            $table->index(['asset_id', 'fetched_at']);
        });
    }

    public function down(): void
    {
        // MySQL replaced its own foreign key index with the combined one, so put it back before dropping that.
        if (! Schema::hasIndex('exchange_rates', 'exchange_rates_asset_id_foreign')) {
            Schema::table('exchange_rates', function (Blueprint $table) {
                $table->index('asset_id', 'exchange_rates_asset_id_foreign');
            });
        }

        Schema::table('exchange_rates', function (Blueprint $table) {
            $table->dropIndex(['asset_id', 'fetched_at']);
        });

        Schema::table('trade_requests', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });
    }
};
