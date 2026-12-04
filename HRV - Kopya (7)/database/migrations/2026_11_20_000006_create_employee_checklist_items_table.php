<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_checklist_items', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('checklist_item_id');

            $table->boolean('is_received')->default(false);
            $table->date('received_date')->nullable();
            $table->string('note', 500)->nullable();

            $table->unsignedBigInteger('checked_by')->nullable();
            $table->timestamp('checked_at')->nullable();

            $table->timestamps();

            $table->unique(['employee_id', 'checklist_item_id'], 'uq_emp_checklist');
            $table->index('employee_id');
            $table->index('checklist_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_checklist_items');
    }
};
