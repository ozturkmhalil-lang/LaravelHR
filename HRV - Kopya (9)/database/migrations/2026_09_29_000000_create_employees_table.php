<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            // ── Sekme 1: İstihdam & Organizasyon ──
            $table->id();
            $table->string('employee_id', 50)->unique();
            $table->string('photo', 255)->nullable();
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('sur_name', 100);
            $table->unsignedBigInteger('company_main_id')->nullable();
            $table->unsignedBigInteger('main_department_id')->nullable();
            $table->unsignedBigInteger('sub_department_id')->nullable();
            $table->unsignedBigInteger('job_title_id')->nullable();
            $table->enum('employment_type', ['full_time', 'part_time', 'contract', 'intern', 'temporary'])->default('full_time');
            $table->enum('contract_type', ['permanent', 'fixed_term', 'probation', 'freelance'])->default('permanent');
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->unsignedBigInteger('grade_id')->nullable();
            $table->unsignedBigInteger('reports_to_id')->nullable();
            $table->enum('collar_id', ['white', 'blue', 'no_collar'])->default('white');
            $table->unsignedBigInteger('shift_id')->nullable();
            $table->date('hired_on')->nullable();
            $table->enum('is_active', ['active', 'inactive'])->default('active');
            $table->date('probation_end_date')->nullable();
            $table->date('termination_date')->nullable();
            $table->text('termination_reason')->nullable();

            // ── Sekme 2: Kişisel Bilgiler ──
            $table->string('identity_no', 50)->nullable();
            $table->string('social_security_no', 50)->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->date('birth_date')->nullable();
            $table->string('birth_place', 150)->nullable();
            $table->enum('marital_status', ['single', 'married', 'divorced', 'widowed'])->nullable();
            $table->string('nationality', 100)->nullable();
            $table->unsignedBigInteger('education_status_id')->nullable();
            $table->string('field_of_study', 150)->nullable();
            $table->string('graduation_school', 150)->nullable();
            $table->string('languages', 255)->nullable();
            $table->text('about')->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone_cell', 50)->nullable();
            $table->text('adress')->nullable();
            $table->string('address_city', 100)->nullable();
            $table->string('address_country', 100)->nullable();
            $table->string('passport_no', 50)->nullable();
            $table->date('passport_expiry')->nullable();
            $table->enum('military_status', ['completed', 'exempt', 'postponed', 'not_applicable'])->nullable();
            $table->enum('disability_status', ['none', 'partial', 'full'])->default('none');
            $table->decimal('disability_rate', 5, 2)->nullable();
            $table->string('phone_emergency', 50)->nullable();
            $table->string('phone_emergency_name', 150)->nullable();

            // ── Sekme 3: Sistem & Hesap ──
            $table->string('password')->nullable();
            $table->boolean('overtime')->default(false);
            $table->boolean('suggestion_memb')->default(false);
            $table->string('lang', 5)->default('tr');
            $table->decimal('salary_amount', 12, 2)->nullable();
            $table->enum('salary_currency', ['TRY', 'USD', 'EUR', 'GBP'])->default('TRY');
            $table->string('bank_name', 150)->nullable();
            $table->string('bank_iban', 50)->nullable();
            $table->string('payroll_id', 50)->nullable();
            $table->string('time_attendace_id', 50)->nullable();
            $table->unsignedBigInteger('cost_center_id')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->timestamps();

            // Indexes
            $table->index('company_main_id');
            $table->index('main_department_id');
            $table->index('manager_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
