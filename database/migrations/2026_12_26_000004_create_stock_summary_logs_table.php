<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stock_summary_logs')) {
            Schema::create('stock_summary_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('shop_id')->default(1)->index();
                $table->enum('target', ['BULLION_GOLD', 'BULLION_SILVER', 'SHOP_CASH', 'BANK']);
                $table->unsignedBigInteger('target_id')->nullable();
                $table->decimal('old_value', 14, 3)->default(0);
                $table->decimal('new_value', 14, 3)->default(0);
                $table->string('remark', 255)->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('ip', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['shop_id', 'target', 'target_id'], 'ss_logs_shop_target_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_summary_logs');
    }
};
