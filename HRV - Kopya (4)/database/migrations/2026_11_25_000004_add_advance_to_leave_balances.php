<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_balances', function (Blueprint $table) {
            $table->boolean('allow_advance')->default(false)->after('remaining_balance');
            $table->integer('max_advance_days')->default(0)->after('allow_advance');
        });
    }

    public function down(): void
    {
        Schema::table('leave_balances', function (Blueprint $table) {
            $table->dropColumn(['allow_advance', 'max_advance_days']);
        });
    }
};
