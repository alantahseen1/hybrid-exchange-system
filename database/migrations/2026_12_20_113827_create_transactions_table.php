<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trade_request_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('trade_type');
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->foreignId('counter_asset_id')->constrained('assets')->restrictOnDelete();
            $table->decimal('quantity', 20, 4);
            $table->decimal('agreed_price', 20, 4);
            $table->decimal('total_amount', 20, 4);
            $table->foreignId('executed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
