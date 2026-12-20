<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('asset_type');
            $table->unsignedSmallInteger('purity')->nullable();
            $table->string('unit');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
