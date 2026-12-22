<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One new column. Every existing row becomes a "reference" (internet) price.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exchange_rates', function (Blueprint $table) {
            $table->string('price_type', 20)->default('reference')->after('asset_id');
        });
    }

    public function down(): void
    {
        // Without the column, an office price would look like an internet price.
        DB::table('exchange_rates')->where('price_type', '!=', 'reference')->delete();

        Schema::table('exchange_rates', function (Blueprint $table) {
            $table->dropColumn('price_type');
        });
    }
};
