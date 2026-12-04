<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->boolean('requires_approval')->default(true)->after('allows_backdated');
            $table->integer('auto_approve_after_days')->nullable()->after('requires_approval');
        });
    }

    public function down(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropColumn(['requires_approval', 'auto_approve_after_days']);
        });
    }
};
