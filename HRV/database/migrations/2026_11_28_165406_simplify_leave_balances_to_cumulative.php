<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ══ ESKİ KOLONLARI KALDIR ══
        $drop = [];

        foreach (['total_balance', 'remaining_balance', 'carried_over_days', 'carry_over_applied'] as $col) {
            if (Schema::hasColumn('leave_balances', $col)) {
                $drop[] = $col;
            }
        }

        if (!empty($drop)) {
            Schema::table('leave_balances', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }

        // ══ entitlement_days — yoksa ekle ══
        if (!Schema::hasColumn('leave_balances', 'entitlement_days')) {
            Schema::table('leave_balances', function (Blueprint $table) {
                $table->decimal('entitlement_days', 5, 2)->default(0)->after('year');
            });
        }

        // ══ GENERATED COLUMNS — koşulsuz ekle ══
        Schema::table('leave_balances', function (Blueprint $table) {
            $table->decimal('total_balance', 5, 2)
                  ->storedAs('entitlement_days')
                  ->after('entitlement_days');

            $table->decimal('remaining_balance', 5, 2)
                  ->storedAs('entitlement_days - used_balance')
                  ->after('used_balance');
        });
    }

    public function down(): void
    {
        Schema::table('leave_balances', function (Blueprint $table) {
            $table->dropColumn(['total_balance', 'remaining_balance']);
        });

        Schema::table('leave_balances', function (Blueprint $table) {
            $table->decimal('total_balance', 5, 2)->default(0)->after('entitlement_days');
            $table->decimal('remaining_balance', 5, 2)->default(0)->after('used_balance');
        });
    }
};
