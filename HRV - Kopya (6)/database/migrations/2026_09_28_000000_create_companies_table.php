<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->bigIncrements('company_id');

            $table->string('logo', 255)->nullable();
            $table->string('company_name', 255);
            $table->string('company_code', 50)->nullable();
            $table->string('brand_name', 255)->nullable();
            $table->string('tax_number', 50)->nullable();
            $table->string('tax_office', 150)->nullable();
            $table->string('trade_registry_number', 50)->nullable();
            $table->string('email', 255);
            $table->string('website', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('adress', 500)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('currency', 10)->default('TRY');
            $table->string('language', 5)->default('tr');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->enum('legal_form', ['limited', 'joint', 'sole', 'other'])->default('limited');
            $table->unsignedBigInteger('parent_company_id')->nullable();
            $table->text('description')->nullable();

            $table->timestamps();

            // Indexler
            $table->index('company_code');
            $table->index('tax_number');
            $table->index('email');

            // Self-referencing FK (parent company)
            $table->foreign('parent_company_id')
                ->references('company_id')
                ->on('companies')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
