<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Kolon ekle (nullable)
        Schema::table('leave_types', function (Blueprint $table) {
            $table->unsignedBigInteger('rule_id')->nullable()->after('leave_type_id');
        });

        // 2) GENEL kuralı oluştur
        $ruleId = DB::table('leave_rules')->insertGetId([
            'code'        => 'GENEL',
            'name'        => 'Genel İzin Kuralları',
            'description' => 'Varsayılan izin kuralları',
            'is_active'   => true,
            'sort_order'  => 0,
            'created_by'  => 1,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        // 3) Mevcut türleri GENEL kuralına taşı
        DB::table('leave_types')->update(['rule_id' => $ruleId]);

        // 4) NOT NULL yap
        Schema::table('leave_types', function (Blueprint $table) {
            $table->unsignedBigInteger('rule_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropColumn('rule_id');
        });
    }
};
