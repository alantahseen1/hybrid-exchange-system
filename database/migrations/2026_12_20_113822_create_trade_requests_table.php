<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('trade_type');
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->foreignId('counter_asset_id')->constrained('assets')->restrictOnDelete();
            $table->decimal('quantity', 20, 4);
            $table->decimal('reference_price', 20, 4);
            $table->decimal('bazaar_price', 20, 4)->nullable();
            $table->foreignId('price_entered_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('price_sent_at')->nullable();
            $table->string('client_decision')->default('pending');
            $table->timestamp('decision_at')->nullable();
            $table->string('status')->default('new');
            $table->timestamps();
            $table->index(['client_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_requests');
    }
};
