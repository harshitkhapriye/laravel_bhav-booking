<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('bill_no', 30)->unique();
            $table->date('bill_date')->index();
            $table->decimal('items_total', 15, 2)->default(0.00);
            $table->decimal('misc_charges', 15, 2)->default(0.00);
            $table->decimal('discount', 15, 2)->default(0.00);
            $table->decimal('total_amount', 15, 2)->default(0.00);
            $table->decimal('advance_adjusted', 15, 2)->default(0.00);
            $table->decimal('paid_now', 15, 2)->default(0.00);
            $table->enum('payment_mode', ['CASH', 'ONLINE', 'BOTH'])->nullable();
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->decimal('balance', 15, 2)->default(0.00);
            $table->text('remark')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_bills');
    }
};
