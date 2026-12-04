<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leaves', function (Blueprint $table) {
            $table->boolean('advance_approved')->default(false)->after('status');
            $table->timestamp('advance_approved_at')->nullable()->after('advance_approved');
            $table->unsignedBigInteger('advance_approved_by')->nullable()->after('advance_approved_at');
            $table->decimal('advance_days', 5, 2)->default(0)->after('advance_approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('leaves', function (Blueprint $table) {
            $table->dropColumn([
                'advance_approved',
                'advance_approved_at',
                'advance_approved_by',
                'advance_days',
            ]);
        });
    }
};
