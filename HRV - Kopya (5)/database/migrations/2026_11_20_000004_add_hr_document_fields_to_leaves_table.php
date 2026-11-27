<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leaves', function (Blueprint $table) {
            $table->enum('document_status', ['pending', 'received'])
                  ->default('pending')
                  ->after('status');

            $table->timestamp('document_received_at')->nullable()->after('document_status');

            $table->timestamp('hr_approved_at')->nullable()->after('document_received_at');
            $table->unsignedBigInteger('hr_approved_by')->nullable()->after('hr_approved_at');

            $table->timestamp('reminder_sent_at')->nullable()->after('hr_approved_by');
            $table->unsignedInteger('reminder_count')->default(0)->after('reminder_sent_at');

            $table->timestamp('approval_cancelled_at')->nullable()->after('reminder_count');
            $table->unsignedBigInteger('approval_cancelled_by')->nullable()->after('approval_cancelled_at');
            $table->string('cancellation_reason', 500)->nullable()->after('approval_cancelled_by');

            $table->index('document_status');
        });
    }

    public function down(): void
    {
        Schema::table('leaves', function (Blueprint $table) {
            $table->dropIndex(['document_status']);
            $table->dropColumn([
                'document_status',
                'document_received_at',
                'hr_approved_at',
                'hr_approved_by',
                'reminder_sent_at',
                'reminder_count',
                'approval_cancelled_at',
                'approval_cancelled_by',
                'cancellation_reason',
            ]);
        });
    }
};
