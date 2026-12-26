<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('shop_cash')) {
            Schema::create('shop_cash', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('shop_id')->default(1)->unique();
                $table->decimal('amount', 14, 2)->default(0);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_cash');
    }
};
