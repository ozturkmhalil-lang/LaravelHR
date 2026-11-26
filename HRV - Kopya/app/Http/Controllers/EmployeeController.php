<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Exports\EmployeeExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{

    public function showResetForm(Request $request, $token)
    {
        return view('employee-reset-password', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $reset = DB::table('password_resets')
            ->where('email', $request->email)
            ->where('token', $request->token)
            ->first();

        if (!$reset) {
            return back()->withErrors(['email' => 'Geçersiz veya süresi dolmuş token.']);
        }

        $employee = Employee::where('email', $request->email)->first();
        if (!$employee) {
            return back()->withErrors(['email' => 'Kullanıcı bulunamadı.']);
        }

        $employee->password = Hash::make($request->password);
        $employee->save();

        DB::table('password_resets')->where('email', $request->email)->delete();

        return redirect()->route('employees.index')->with('message', 'Şifreniz başarıyla güncellendi.');
    }



    /**
     * Employee listesi sayfasını açar.
     * CRUD işlemleri Livewire component içinde yapılır.
     */
    public function index()
    {
        return view('employees');
    }

    /**
     * Tüm çalışanları PDF olarak indir.
     */
    public function exportPdf()
    {
        $employees = Employee::with('company')
            ->orderBy('id', 'desc')
            ->get();

        $pdf = Pdf::loadView('exports.employees-pdf', compact('employees'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('calisanlar-' . date('Y-m-d') . '.pdf');
    }

    /**
     * Tüm çalışanları Excel (.xlsx) olarak indir.
     */
    public function exportExcel()
    {
        return Excel::download(new EmployeeExport(), 'calisanlar-' . date('Y-m-d') . '.xlsx');
    }
}
