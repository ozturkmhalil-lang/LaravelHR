<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Generated column: yıllık izin ise 1, değilse NULL
        Schema::table('leave_types', function (Blueprint $table) {
            $table->tinyInteger('annual_flag')
                  ->nullable()
                  ->storedAs('IF(used_in_annual_leave = 1, 1, NULL)')
                  ->after('used_in_annual_leave');
        });

        // Unique index: sadece bir satır 1 olabilir (NULL'lar serbest)
        Schema::table('leave_types', function (Blueprint $table) {
            $table->unique('annual_flag', 'uniq_annual_leave_type');
        });
    }

    public function down(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropUnique('uniq_annual_leave_type');
            $table->dropColumn('annual_flag');
        });
    }
};
