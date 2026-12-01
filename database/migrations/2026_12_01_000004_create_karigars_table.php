<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karigars', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shop_id')->default(1)->index();
            $table->string('name', 120)->index();
            $table->string('phone', 15)->unique();
            $table->string('email', 150)->nullable();
            $table->string('specialty', 150)->nullable();
            $table->string('state_id', 60)->nullable();
            $table->string('dist_id', 60)->nullable();
            $table->text('address')->nullable();
            $table->string('pin_code', 10)->nullable();
            $table->text('adhar')->nullable();
            $table->text('pan')->nullable();
            $table->string('gst_num', 20)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('karigars');
    }
};
