<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;


return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_rules', function (Blueprint $table) {
            $table->boolean('is_default')->default(false)->after('is_active');
        });

        // Sadece bir kural genel olabilir (unique index)
        Schema::table('leave_rules', function (Blueprint $table) {
            $table->tinyInteger('default_flag')
                  ->nullable()
                  ->storedAs('IF(is_default = 1, 1, NULL)')
                  ->after('is_default');

            $table->unique('default_flag', 'uniq_default_leave_rule');
        });

        // Mevcut GENEL kuralını varsayılan yap
        DB::table('leave_rules')->where('code', 'GENEL')->update(['is_default' => 1]);
    }

    public function down(): void
    {
        Schema::table('leave_rules', function (Blueprint $table) {
            $table->dropUnique('uniq_default_leave_rule');
            $table->dropColumn('default_flag');
            $table->dropColumn('is_default');
        });
    }
};
