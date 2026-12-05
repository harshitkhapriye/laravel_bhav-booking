<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'making_weight_basis')) {
                $table->string('making_weight_basis', 10)->nullable()->after('rate_type');
            }
            if (! Schema::hasColumn('orders', 'fine_formula')) {
                $table->string('fine_formula', 20)->nullable()->after('making_weight_basis');
            }
            if (! Schema::hasColumn('orders', 'amount_round')) {
                $table->tinyInteger('amount_round')->nullable()->after('fine_formula');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'making_total')) {
                $table->decimal('making_total', 12, 2)->default(0)->after('labor_charge');
            }
            if (! Schema::hasColumn('order_items', 'metal_value')) {
                $table->decimal('metal_value', 14, 2)->default(0)->after('making_total');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['amount_round', 'fine_formula', 'making_weight_basis'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            foreach (['metal_value', 'making_total'] as $col) {
                if (Schema::hasColumn('order_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
