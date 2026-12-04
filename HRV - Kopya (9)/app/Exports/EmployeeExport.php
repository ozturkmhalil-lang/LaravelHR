<?php

namespace App\Exports;

use App\Models\Employee;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EmployeeExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    public function collection(): Collection
    {
        return Employee::with('company')->orderBy('id', 'desc')->get();
    }

    public function headings(): array
    {
        return [
            '#',
            'Çalışan No',
            'Ad',
            'Soyad',
            'Şirket',
            'Departman',
            'Ünvan',
            'İstihdam Türü',
            'Sözleşme Türü',
            'Yaka',
            'İşe Giriş',
            'E-posta',
            'Telefon',
            'Durum',
            'Oluşturma Tarihi',
        ];
    }

    public function map($emp): array
    {
        $employmentMap = [
            'full_time'  => 'Tam Zamanlı',
            'part_time'  => 'Yarı Zamanlı',
            'contract'   => 'Sözleşmeli',
            'intern'     => 'Stajyer',
            'temporary'  => 'Geçici',
        ];

        $contractMap = [
            'permanent'  => 'Süresiz',
            'fixed_term' => 'Belirli Süreli',
            'probation'  => 'Deneme',
            'freelance'  => 'Serbest',
        ];

        $collarMap = [
            'white'     => 'Beyaz Yaka',
            'blue'      => 'Mavi Yaka',
            'no_collar' => 'Diğer',
        ];

        return [
            $emp->id,
            $emp->employee_id,
            $emp->first_name,
            $emp->sur_name,
            $emp->company?->company_name ?? '-',
            $emp->main_department_id ?? '-',
            $emp->job_title_id ?? '-',
            $employmentMap[$emp->employment_type] ?? $emp->employment_type,
            $contractMap[$emp->contract_type] ?? $emp->contract_type,
            $collarMap[$emp->collar_id] ?? $emp->collar_id,
            $emp->hired_on?->format('d.m.Y'),
            $emp->email ?? '-',
            $emp->phone_cell ?? '-',
            $emp->getRawOriginal('is_active') === 'active' ? 'Aktif' : 'Pasif',
            $emp->created_at?->format('d.m.Y H:i'),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
