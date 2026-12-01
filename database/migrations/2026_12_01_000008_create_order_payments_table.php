<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->enum('mode', ['CASH', 'ONLINE']);
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->string('bank_name', 100)->nullable();
            $table->decimal('amount', 15, 2);
            $table->enum('source', ['ORDER_ADVANCE', 'SALE_SETTLEMENT'])->default('ORDER_ADVANCE');
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('paid_at')->index();
            $table->timestamps();

            $table->index(['order_id', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_payments');
    }
};
