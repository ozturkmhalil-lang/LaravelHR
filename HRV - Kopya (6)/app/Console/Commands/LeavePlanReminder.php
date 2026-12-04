<?php

namespace App\Console\Commands;

use App\Models\LeavePlanPeriod;
use App\Models\LeavePlanRequest;
use App\Models\Employee;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class LeavePlanReminder extends Command
{
    protected $signature = 'leave-plan:remind';
    protected $description = 'Plan dönemi kapanmadan önce hatırlatma gönder';

    public function handle()
    {
        $period = LeavePlanPeriod::active()->first();

        if (!$period) {
            $this->info('Aktif dönem yok.');
            return;
        }

        // Kapanışa 3 gün kaldı mı?
        if (now()->diffInDays($period->closes_at, false) > 3) {
            $this->info('Hatırlatma zamanı değil.');
            return;
        }

        // Plan girmemiş çalışanlar
        $plannedIds = LeavePlanRequest::where('period_id', $period->id)
            ->pluck('employee_id')
            ->unique();

        $missing = Employee::where('is_active', 'active')
            ->whereNotNull('email')
            ->whereNotIn('id', $plannedIds)
            ->get();

        foreach ($missing as $emp) {
            Mail::to($emp->email)->queue(new \App\Mail\LeavePlanReminder($period, $emp));
        }

        $this->info($missing->count() . ' çalışana hatırlatma gönderildi.');
    }
}
