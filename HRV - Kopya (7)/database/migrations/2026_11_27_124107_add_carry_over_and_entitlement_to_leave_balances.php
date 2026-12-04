<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Yeni kolonlar
        Schema::table('leave_balances', function (Blueprint $table) {
            $table->decimal('carried_over_days', 5, 2)->default(0)->after('year');
            $table->decimal('entitlement_days', 5, 2)->default(0)->after('carried_over_days');
        });

        // 2) Mevcut total_balance → entitlement_days
        DB::table('leave_balances')->update([
            'entitlement_days' => DB::raw('total_balance'),
        ]);

        // 3) Eski kolonları kaldır
        Schema::table('leave_balances', function (Blueprint $table) {
            $table->dropColumn(['total_balance', 'remaining_balance']);
        });

        // 4) Generated olarak yeniden ekle
        Schema::table('leave_balances', function (Blueprint $table) {
            $table->decimal('total_balance', 5, 2)
                  ->storedAs('carried_over_days + entitlement_days')
                  ->after('entitlement_days');

            $table->decimal('remaining_balance', 5, 2)
                  ->storedAs('total_balance - used_balance')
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

        DB::table('leave_balances')->update([
            'total_balance'     => DB::raw('carried_over_days + entitlement_days'),
            'remaining_balance' => DB::raw('carried_over_days + entitlement_days - used_balance'),
        ]);

        Schema::table('leave_balances', function (Blueprint $table) {
            $table->dropColumn(['carried_over_days', 'entitlement_days']);
        });
    }
};
