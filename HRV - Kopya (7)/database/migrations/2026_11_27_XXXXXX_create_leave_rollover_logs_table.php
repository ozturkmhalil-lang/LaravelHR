<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_rollover_logs', function (Blueprint $table) {
            $table->id();
            $table->year('from_year');
            $table->year('to_year');
            $table->unsignedBigInteger('user_id');
            $table->integer('created_count')->default(0);
            $table->integer('updated_count')->default(0);
            $table->integer('skipped_count')->default(0);
            $table->json('details')->nullable();
            $table->timestamps();

            $table->index(['from_year', 'to_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_rollover_logs');
    }
};
