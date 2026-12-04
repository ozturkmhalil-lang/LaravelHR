<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->integer('min_seniority_months')->default(0)->after('accrual_anchor');
        });

        // Yıllık izin türleri → 12 ay
        DB::table('leave_types')
            ->where('used_in_annual_leave', 1)
            ->update(['min_seniority_months' => 12]);
    }

    public function down(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropColumn('min_seniority_months');
        });
    }
};
