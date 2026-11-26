<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Plan dönemleri ──
        Schema::create('leave_plan_periods', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedSmallInteger('year');
            $table->string('title', 150);
            $table->date('opens_at');
            $table->date('closes_at');
            $table->enum('status', ['draft', 'open', 'closed'])->default('draft');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique('year');
        });

        // ── Çalışan plan talepleri ──
        Schema::create('leave_plan_requests', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('period_id');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('leave_type_id');

            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('duration', 5, 2);

            $table->unsignedTinyInteger('priority')->default(1);   // 1, 2, 3
            $table->text('note')->nullable();

            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('rejection_reason')->nullable();

            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->unsignedBigInteger('leave_id')->nullable();    // onaylanınca oluşan izin

            $table->timestamps();

            $table->index(['period_id', 'employee_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_plan_requests');
        Schema::dropIfExists('leave_plan_periods');
    }
};
