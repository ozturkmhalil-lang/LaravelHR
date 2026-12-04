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
            $table->boolean('allows_backdated')->default(true)->change();
        });

        // Mevcut kayıtları da true yap
        DB::table('leave_types')->update(['allows_backdated' => 1]);
    }

    public function down(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->boolean('allows_backdated')->default(false)->change();
        });
    }
};
