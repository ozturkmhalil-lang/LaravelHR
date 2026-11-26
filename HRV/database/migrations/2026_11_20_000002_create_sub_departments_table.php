<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_departments', function (Blueprint $table) {
            $table->bigIncrements('sub_department_id');

            // --- Genel Bilgiler ---
            $table->unsignedBigInteger('department_id');  // Bağlı olduğu ana departman
            $table->string('name', 150);                  // Alt Departman Adı
            $table->string('code', 50)->unique();         // Kod
            $table->text('description')->nullable();      // Açıklama

            // --- Değişiklik Bilgileri ---
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->integer('version')->default(1);

            // --- Durum ---
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index('department_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_departments');
    }
};
