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
            $table->boolean('allow_advance')->default(false)->after('is_active');
            $table->decimal('max_advance_days', 5, 2)->default(0)->after('allow_advance');
        });

        // Yıllık izin türünde avans açık
        DB::table('leave_types')
            ->where('name', 'like', '%Yıllık%')
            ->orWhere('name', 'like', '%Yillik%')
            ->update([
                'allow_advance'    => true,
                'max_advance_days' => 10,
            ]);
    }

    public function down(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropColumn(['allow_advance', 'max_advance_days']);
        });
    }
};
