<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Eski kolonları kaldır
        Schema::table('leave_balances', function (Blueprint $table) {
            $table->dropColumn(['total_balance', 'remaining_balance']);
        });

        Schema::table('leave_balances', function (Blueprint $table) {
            $table->dropColumn(['carried_over_days', 'carry_over_applied']);
        });

        // Yeni tanım: total = entitlement, remaining = entitlement - used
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
            $table->decimal('carried_over_days', 5, 2)->default(0)->after('year');
            $table->boolean('carry_over_applied')->default(false)->after('max_advance_days');
            $table->decimal('total_balance', 5, 2)
                  ->storedAs('carried_over_days + entitlement_days')
                  ->after('entitlement_days');
            $table->decimal('remaining_balance', 5, 2)
                  ->storedAs('total_balance - used_balance')
                  ->after('used_balance');
        });
    }
};
