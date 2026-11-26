public function approve($id)
{
    $plan = LeavePlanRequest::find($id);
    if (!$plan || $plan->status !== 'pending') return;

    $plan->update([
        'status'      => 'approved',
        'reviewed_by' => auth()->id(),
        'reviewed_at' => now(),
    ]);

    // İzin talebi oluştur (pending)
    $leave = \App\Models\Leave::create([
        'employee_id'   => $plan->employee_id,
        'leave_type_id' => $plan->leave_type_id,
        'start_date'    => $plan->start_date,
        'end_date'      => $plan->end_date,
        'duration'      => $plan->duration,
        'reason'        => 'Yıllık plan: ' . ($plan->note ?? ''),
        'status'        => 'pending',
    ]);

    $plan->update(['leave_id' => $leave->leave_id]);

    session()->flash('message', 'Plan onaylandı ve izin talebi oluşturuldu.');
}
