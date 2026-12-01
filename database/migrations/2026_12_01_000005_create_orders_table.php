<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->default(1)->index();
            $table->string('order_unique', 30)->unique();
            $table->uuid('request_token')->nullable()->unique();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->enum('custo_type', ['c', 's'])->default('c');
            $table->string('custo_name', 150)->nullable();
            $table->string('custo_phone', 20)->nullable();
            $table->date('order_date')->index();
            $table->date('delivery_date')->nullable()->index();
            $table->boolean('is_urgent')->default(false)->index();
            $table->enum('rate_type', ['fixed', 'delivery'])->default('fixed');
            $table->decimal('metal_rate', 15, 2)->default(0.00);
            $table->decimal('making_rate', 15, 2)->default(0.00);
            $table->decimal('total_making', 15, 2)->default(0.00);
            $table->decimal('misc_charges', 15, 2)->default(0.00);
            $table->decimal('ghat_allowance', 8, 2)->default(0.00);
            $table->decimal('total_payable', 15, 2)->default(0.00);
            $table->decimal('cash_adv', 15, 2)->default(0.00);
            $table->decimal('online_adv', 15, 2)->default(0.00);
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();

            // Metal advance fields (single, gold, silver, or both)
            $table->enum('metal_adv_type', ['gold', 'silver', 'both'])->nullable();
            $table->enum('metal_adv_category', ['kacha', 'bullion', 'old_jewellery'])->nullable()->default('kacha');
            $table->decimal('metal_adv_wt', 12, 3)->default(0.000);
            $table->decimal('metal_adv_amount', 15, 2)->default(0.00);

            $table->enum('gold_adv_category', ['kacha', 'bullion', 'old_jewellery'])->nullable();
            $table->string('gold_adv_jewellery_type', 100)->nullable();
            $table->decimal('gold_adv_gross', 12, 3)->default(0.000);
            $table->decimal('gold_adv_net', 12, 3)->default(0.000);
            $table->decimal('gold_adv_tunch', 6, 2)->default(0.00);
            $table->decimal('gold_adv_wt', 12, 3)->default(0.000);
            $table->decimal('gold_adv_rate', 15, 2)->default(0.00);
            $table->decimal('gold_adv_amount', 15, 2)->default(0.00);

            $table->enum('silver_adv_category', ['kacha', 'bullion', 'old_jewellery'])->nullable();
            $table->string('silver_adv_jewellery_type', 100)->nullable();
            $table->decimal('silver_adv_gross', 12, 3)->default(0.000);
            $table->decimal('silver_adv_net', 12, 3)->default(0.000);
            $table->decimal('silver_adv_tunch', 6, 2)->default(0.00);
            $table->decimal('silver_adv_wt', 12, 3)->default(0.000);
            $table->decimal('silver_adv_rate', 15, 2)->default(0.00);
            $table->decimal('silver_adv_amount', 15, 2)->default(0.00);

            $table->decimal('balance_due', 15, 2)->default(0.00);
            $table->unsignedTinyInteger('status')->default(0)->index(); // 0: pending, 1: in process, 2: ready, 3: delivered
            $table->foreignId('karigar_id')->nullable()->constrained('karigars')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->string('design_image', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
