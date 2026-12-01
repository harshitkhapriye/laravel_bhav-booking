<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jewellery_types', function (Blueprint $table) {
            $table->id();
            $table->enum('metal', ['GOLD', 'SILVER'])->index();
            $table->string('name', 100);
            $table->timestamps();

            $table->unique(['metal', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jewellery_types');
    }
};
