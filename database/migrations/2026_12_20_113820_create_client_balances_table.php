<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 20, 4);
            $table->timestamp('updated_at')->useCurrent();
            $table->unique(['client_id', 'asset_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_balances');
    }
};
