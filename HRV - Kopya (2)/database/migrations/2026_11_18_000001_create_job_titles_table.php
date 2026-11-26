<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_titles', function (Blueprint $table) {
            $table->bigIncrements('job_title_id');

            // --- Genel Bilgiler ---
            $table->string('name', 150);
            $table->string('code', 50)->unique();
            $table->string('department', 150)->nullable();
            $table->string('cadre_level', 100)->nullable();
            $table->integer('org_order')->nullable();

            // --- Organizasyon ---
            $table->unsignedBigInteger('first_manager_id')->nullable();
            $table->unsignedBigInteger('hierarchical_manager_id')->nullable();
            $table->unsignedBigInteger('deputy_id')->nullable();
            $table->integer('team_size')->nullable();
            $table->string('budget_responsibility', 100)->nullable();
            $table->string('decision_level', 50)->nullable();

            // --- Görev Tanımı ---
            $table->text('job_description')->nullable();
            $table->text('main_duties')->nullable();
            $table->text('authorities')->nullable();

            // --- Nitelikler ---
            $table->string('education_level', 100)->nullable();
            $table->integer('experience_years')->nullable();
            $table->string('foreign_language', 100)->nullable();
            $table->text('job_requirements')->nullable();
            $table->text('certificates')->nullable();

            // --- Yetkinlikler ---
            $table->text('core_competencies')->nullable();
            $table->text('technical_competencies')->nullable();
            $table->text('leadership_competencies')->nullable();
            $table->text('digital_competencies')->nullable();

            // --- İlişkiler ---
            $table->text('internal_relations')->nullable();
            $table->text('external_relations')->nullable();

            // --- Çalışma Koşulları ---
            $table->string('work_type', 50)->nullable();
            $table->string('working_hours', 100)->nullable();
            $table->string('travel_requirement', 50)->nullable();
            $table->string('location', 100)->nullable();
            $table->string('emergency_role', 100)->nullable();

            // --- İnsan Kaynakları ---
            $table->string('salary_band', 100)->nullable();
            $table->text('performance_criteria')->nullable();
            $table->string('backup_plan', 150)->nullable();
            $table->string('career_path', 150)->nullable();
            $table->text('promotion_criteria')->nullable();
            $table->string('training_requirement', 100)->nullable();
            $table->string('orientation_period', 50)->nullable();

            // --- Risk & Uyumluluk ---
            $table->string('isg_responsibility', 50)->nullable();
            $table->string('confidentiality_level', 50)->nullable();
            $table->text('ethical_rules')->nullable();

            // --- Değişiklik Bilgileri ---
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->string('last_change_reason', 500)->nullable();
            $table->integer('version')->default(1);

            // --- Durum ---
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_titles');
    }
};
