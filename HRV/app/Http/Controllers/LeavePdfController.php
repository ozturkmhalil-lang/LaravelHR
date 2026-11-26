<?php

namespace App\Http\Controllers;

use App\Models\Leave;
use Barryvdh\DomPDF\Facade\Pdf;

class LeavePdfController extends Controller
{
    public function generatePdf($id)
    {
        $leave = Leave::with(['employee.company', 'leaveType', 'approver'])->findOrFail($id);

        if ($leave->status !== 'approved') {
            abort(403, 'Sadece onaylı izinler için PDF oluşturulabilir.');
        }

        $pdf = Pdf::loadView('pdf.leave-document', compact('leave'))
            ->setPaper('a4', 'portrait')
            ->setOption('margin-top', '20mm')
            ->setOption('margin-bottom', '20mm')
            ->setOption('margin-left', '25mm')
            ->setOption('margin-right', '25mm');

        $fileName = 'izin-belgesi-' . ($leave->employee->first_name ?? '') . '-' . ($leave->employee->sur_name ?? '') . '-' . $leave->leave_id . '.pdf';

        return $pdf->stream($fileName);
    }
}
