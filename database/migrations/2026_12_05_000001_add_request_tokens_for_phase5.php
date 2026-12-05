<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_karigar_assignments', function (Blueprint $table) {
            if (! Schema::hasColumn('order_karigar_assignments', 'request_token')) {
                $table->string('request_token', 64)->nullable()->unique()->after('order_id');
            }
        });

        Schema::table('order_bills', function (Blueprint $table) {
            if (! Schema::hasColumn('order_bills', 'request_token')) {
                $table->string('request_token', 64)->nullable()->unique()->after('bill_no');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_karigar_assignments', function (Blueprint $table) {
            if (Schema::hasColumn('order_karigar_assignments', 'request_token')) {
                $table->dropUnique(['request_token']);
                $table->dropColumn('request_token');
            }
        });

        Schema::table('order_bills', function (Blueprint $table) {
            if (Schema::hasColumn('order_bills', 'request_token')) {
                $table->dropUnique(['request_token']);
                $table->dropColumn('request_token');
            }
        });
    }
};
