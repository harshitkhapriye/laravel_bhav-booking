<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_karigar_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('karigar_id')->constrained('karigars')->restrictOnDelete();
            $table->json('order_item_id')->nullable();
            $table->enum('metal_type', ['GOLD', 'SILVER'])->nullable();
            $table->decimal('approx_weight', 12, 3)->default(0.000);
            $table->decimal('less_weight', 12, 3)->default(0.000);
            $table->decimal('net_weight', 12, 3)->default(0.000);
            $table->string('metal_touch', 50)->nullable();
            $table->decimal('wastage_per', 6, 2)->default(0.00);
            $table->decimal('wastage_gm', 12, 3)->default(0.000);
            $table->decimal('approx_fine', 12, 3)->default(0.000);
            $table->decimal('fine_issued_gm', 12, 3)->default(0.000);
            $table->decimal('fine_issued_silver', 12, 3)->default(0.000);
            $table->decimal('cash_issued', 15, 2)->default(0.00);
            $table->decimal('online_issued', 15, 2)->default(0.00);
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->date('delivery_date')->nullable()->index();

            // Receive from karigar fields
            $table->decimal('received_gross_wt', 12, 3)->nullable();
            $table->decimal('received_less_wt', 12, 3)->nullable();
            $table->decimal('received_net_wt', 12, 3)->nullable();
            $table->decimal('received_fine_wt', 12, 3)->nullable();
            $table->decimal('labour_paid', 15, 2)->default(0.00);
            $table->dateTime('received_at')->nullable();

            $table->enum('status', ['issued', 'received', 'cancelled'])->default('issued')->index();
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'karigar_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_karigar_assignments');
    }
};
