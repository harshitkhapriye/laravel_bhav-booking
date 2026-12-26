<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bullion_stocks')) {
            Schema::create('bullion_stocks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('shop_id')->default(1);
                $table->enum('metal', ['GOLD', 'SILVER']);
                $table->decimal('fine_weight', 12, 3)->default(0);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['shop_id', 'metal'], 'bullion_stocks_shop_metal_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bullion_stocks');
    }
};
