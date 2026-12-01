<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('karigar_assignment_id')->nullable()->constrained('order_karigar_assignments')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->enum('metal_type', ['GOLD', 'SILVER'])->default('GOLD');
            $table->string('jewellery_type', 100)->nullable();
            $table->string('product_name', 150);
            $table->string('purity', 30)->nullable();
            $table->decimal('touch', 6, 2)->default(0.00);
            $table->string('size', 40)->nullable();
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('gross_wt', 12, 3)->default(0.000);
            $table->decimal('less_wt', 12, 3)->default(0.000);
            $table->decimal('net_wt', 12, 3)->default(0.000);
            $table->decimal('wastage_per', 12, 3)->default(0.000); // Stores absolute wastage in grams as read by views
            $table->decimal('wastage_percent', 6, 2)->default(0.00);
            $table->decimal('fine_wt', 12, 3)->default(0.000);
            $table->decimal('rate', 15, 2)->default(0.00);
            $table->string('rate_unit', 20)->default('/gm');
            $table->decimal('making_charge', 15, 2)->default(0.00);
            $table->enum('making_type', ['per_gram', 'fixed', 'per_piece', 'percentage'])->default('per_gram');
            $table->decimal('labor_charge', 15, 2)->default(0.00);
            $table->decimal('total_amount', 15, 2)->default(0.00);
            $table->string('item_remarks', 255)->nullable();
            $table->enum('status', ['pending', 'in_process', 'received', 'completed', 'delivered'])->default('pending')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
