<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('banks')) {
            return;
        }

        Schema::table('banks', function (Blueprint $table) {
            if (! Schema::hasColumn('banks', 'balance')) {
                $table->decimal('balance', 14, 2)->default(0)->after('account_no');
            }
            if (! Schema::hasColumn('banks', 'account_no_masked')) {
                $table->string('account_no_masked', 30)->nullable()->after('account_no');
            }
            if (! Schema::hasColumn('banks', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('balance');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('banks')) {
            return;
        }

        Schema::table('banks', function (Blueprint $table) {
            $drop = [];
            if (Schema::hasColumn('banks', 'balance')) {
                $drop[] = 'balance';
            }
            if (Schema::hasColumn('banks', 'account_no_masked')) {
                $drop[] = 'account_no_masked';
            }
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
