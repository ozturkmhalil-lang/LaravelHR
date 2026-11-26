<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Leave;
use Carbon\Carbon;

class ReportController extends Controller
{

    public function leaveLedger()
    {
        return view('reports.leave-ledger');
    }

    public function annualLeaveLedger()
    {
        return view('reports.annual-leave-ledger');
    }

    public function leaveGantt()
    {
        return view('reports.leave-gantt');
    }

    public function leaveGanttPrint()
    {
        $year       = (int) request()->query('year', now()->year);
        $month      = request()->query('month');
        $department = request()->query('department');
        $leaveType  = request()->query('leave_type');
        $status     = request()->query('status', 'approved');

        $rangeStart = $month
            ? Carbon::create($year, (int) $month, 1)->startOfDay()
            : Carbon::create($year, 1, 1)->startOfDay();

        $rangeEnd = $month
            ? Carbon::create($year, (int) $month, 1)->endOfMonth()->startOfDay()
            : Carbon::create($year, 12, 31)->startOfDay();

        $employeeQuery = Employee::query()
            ->select('id', 'first_name', 'sur_name', 'employee_id', 'main_department_id')
            ->where(function ($q) {
                $q->where('is_active', 'active')->orWhereNull('is_active');
            });

        if ($department) {
            $employeeQuery->where('main_department_id', $department);
        }

        $employees = $employeeQuery->orderBy('first_name')->orderBy('sur_name')->get();

        $leaveQuery = Leave::with('leaveType')
            ->whereIn('employee_id', $employees->pluck('id'))
            ->whereDate('start_date', '<=', $rangeEnd->format('Y-m-d'))
            ->where(function ($q) use ($rangeStart) {
                $q->whereDate('end_date', '>=', $rangeStart->format('Y-m-d'))
                  ->orWhere(function ($q2) use ($rangeStart) {
                      $q2->whereNull('end_date')
                         ->whereDate('start_date', '>=', $rangeStart->format('Y-m-d'));
                  });
            });

        if ($status !== 'all') {
            $leaveQuery->where('status', $status);
        }

        if ($leaveType) {
            $leaveQuery->where('leave_type_id', $leaveType);
        }

        $leaves = $leaveQuery->get()->groupBy('employee_id');

        $rows = $employees->map(function ($emp) use ($leaves, $rangeStart, $rangeEnd) {
            $bars = [];

            foreach ($leaves->get($emp->id, collect()) as $leave) {
                $start = Carbon::parse($leave->start_date)->startOfDay();
                $end   = $leave->end_date ? Carbon::parse($leave->end_date)->startOfDay() : $start->copy();

                if ($start->lt($rangeStart)) $start = $rangeStart->copy();
                if ($end->gt($rangeEnd))     $end   = $rangeEnd->copy();

                if ($start->gt($end)) continue;

                $bars[] = [
                    'name'   => $leave->leaveType->name ?? 'İzin',
                    'color'  => $leave->leaveType->color ?? '#4A6CF7',
                    'status' => $leave->status,
                    'start'  => Carbon::parse($leave->start_date)->format('d.m.Y'),
                    'end'    => $leave->end_date ? Carbon::parse($leave->end_date)->format('d.m.Y') : null,
                    'days'   => (int) round($start->diffInDays($end)) + 1,
                ];
            }

            return ['employee' => $emp, 'bars' => $bars];
        })->filter(fn($r) => count($r['bars']) > 0);

        return view('reports.leave-gantt-print', [
            'year'       => $year,
            'month'      => $month,
            'department' => $department,
            'rows'       => $rows,
        ]);
    }
}
