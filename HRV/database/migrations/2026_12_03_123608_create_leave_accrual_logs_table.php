<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_accrual_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('leave_type_id');
            $table->unsignedBigInteger('leave_rule_id')->nullable();
            $table->year('year');
            $table->date('period_start');
            $table->decimal('days', 5, 2);
            $table->string('trigger', 20)->default('manual');   // manual | lazy | scheduled
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'leave_type_id', 'year']);

            // Aynı dönem için iki kez tahakkuk engeli
            $table->unique(
                ['employee_id', 'leave_type_id', 'period_start'],
                'uniq_accrual_period'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_accrual_logs');
    }
};
