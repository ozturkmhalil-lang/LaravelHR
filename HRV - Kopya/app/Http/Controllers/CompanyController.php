<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Exports\CompanyExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class CompanyController extends Controller
{
    /**
     * Company listesi sayfasını açar.
     * CRUD işlemleri Livewire component içinde yapılır.
     */
    public function index()
    {
        return view('companies');
    }

    /**
     * Tüm şirketleri PDF olarak indir.
     */
    public function exportPdf()
    {
        $companies = Company::orderBy('company_id', 'desc')->get();

        $pdf = Pdf::loadView('exports.companies-pdf', compact('companies'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('sirketler-' . date('Y-m-d') . '.pdf');
    }

    /**
     * Tüm şirketleri Excel (.xlsx) olarak indir.
     */
    public function exportExcel()
    {
        return Excel::download(new CompanyExport(), 'sirketler-' . date('Y-m-d') . '.xlsx');
    }
}
