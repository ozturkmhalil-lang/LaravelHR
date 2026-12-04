<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checklist_reminders', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('employee_id');
            $table->string('type', 30);
            $table->unsignedInteger('missing_count')->default(0);
            $table->unsignedBigInteger('sent_by')->nullable();
            $table->timestamp('sent_at');

            $table->timestamps();

            $table->index(['employee_id', 'type', 'sent_at'], 'idx_reminder_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_reminders');
    }
};
