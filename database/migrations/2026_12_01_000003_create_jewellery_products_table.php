<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jewellery_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jewellery_type_id')->constrained('jewellery_types')->cascadeOnDelete();
            $table->string('item_name', 150);
            $table->decimal('tounch', 6, 2)->default(0.00);
            $table->string('karet', 20)->nullable();
            $table->decimal('wastage', 12, 3)->default(0.000);
            $table->decimal('labour_value', 15, 2)->default(0.00);
            $table->timestamps();

            $table->unique(['jewellery_type_id', 'item_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jewellery_products');
    }
};
