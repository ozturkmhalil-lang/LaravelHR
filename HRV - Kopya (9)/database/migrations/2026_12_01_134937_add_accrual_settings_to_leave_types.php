<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            // Hesaplama
            $table->decimal('default_days', 5, 2)->default(0)->after('day_type');
            $table->boolean('age_rule_enabled')->default(false)->after('default_days');
            $table->decimal('max_balance', 5, 2)->nullable()->after('age_rule_enabled');
            $table->boolean('allows_half_day')->default(false)->after('max_balance');

            // Eksi bakiye
            $table->decimal('negative_days', 5, 2)->nullable()->after('allows_half_day');
            $table->boolean('negative_unlimited')->default(false)->after('negative_days');

            // Tahakkuk
            $table->enum('accrual_period', ['daily', 'monthly', 'yearly'])->default('yearly')->after('negative_unlimited');
            $table->enum('accrual_timing', ['period_start', 'period_end'])->default('period_start')->after('accrual_period');
            $table->enum('accrual_anchor', ['hire_date', 'calendar_year'])->default('calendar_year')->after('accrual_timing');

            // Kurallar
            $table->boolean('requires_document')->default(false)->after('accrual_anchor');
            $table->boolean('requires_substitute')->default(false)->after('requires_document');
            $table->decimal('min_request_days', 5, 2)->nullable()->after('requires_substitute');
            $table->integer('advance_notice_days')->default(0)->after('min_request_days');
            $table->boolean('allows_backdated')->default(false)->after('advance_notice_days');
        });

        // Kıdem kuralı tablosu
        Schema::create('leave_type_seniority_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('leave_type_id');
            $table->integer('min_year');
            $table->integer('max_year')->nullable();
            $table->decimal('days', 5, 2);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index('leave_type_id');
            $table->foreign('leave_type_id')
                  ->references('leave_type_id')
                  ->on('leave_types')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_type_seniority_rules');

        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropColumn([
                'default_days', 'age_rule_enabled', 'max_balance', 'allows_half_day',
                'negative_days', 'negative_unlimited',
                'accrual_period', 'accrual_timing', 'accrual_anchor',
                'requires_document', 'requires_substitute',
                'min_request_days', 'advance_notice_days', 'allows_backdated',
            ]);
        });
    }
};
