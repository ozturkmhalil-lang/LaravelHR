<?php

namespace App\Exports;

use App\Models\Company;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;


class CompanyExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    public function collection(): Collection
    {
        return Company::with('parent')->orderBy('company_id', 'desc')->get();
    }

    public function headings(): array
    {
        return [
            '#',
            'Şirket Adı',
            'Marka Adı',
            'Şirket Kodu',
            'Vergi No',
            'Vergi Dairesi',
            'Ticaret Sicil No',
            'Şirket Türü',
            'E-posta',
            'Web Sitesi',
            'Telefon',
            'Adres',
            'Şehir',
            'Ülke',
            'Üst Şirket',
            'Para Birimi',
            'Dil',
            'Durum',
            'Açıklama',
            'Oluşturma Tarihi',
        ];
    }

    public function map($company): array
    {
        $legalFormMap = [
            'limited' => 'Limited Şirket',
            'joint'   => 'Anonim Şirket',
            'sole'    => 'Şahıs Şirketi',
            'other'   => 'Diğer',
        ];

        return [
            $company->company_id,
            $company->company_name,
            $company->brand_name ?? '-',
            $company->company_code ?? '-',
            $company->tax_number ?? '-',
            $company->tax_office ?? '-',
            $company->trade_registry_number ?? '-',
            $legalFormMap[$company->legal_form] ?? $company->legal_form,
            $company->email,
            $company->website ?? '-',
            $company->phone ?? '-',
            $company->address ?? '-',
            $company->city ?? '-',
            $company->country ?? '-',
            $company->parent?->company_name ?? '-',
            $company->currency,
            strtoupper($company->language),
            $company->getRawOriginal('is_active') === 'active' ? 'Aktif' : 'Pasif',
            $company->description ?? '-',
            $company->created_at?->format('d.m.Y H:i'),
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

}
