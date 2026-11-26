<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Şirket Listesi</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 11px; color: #333; }
        h2 { text-align: center; margin-bottom: 20px; }
        .meta { text-align: center; color: #888; margin-bottom: 16px; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f0f0f0; padding: 6px; text-align: left; font-size: 10px; }
        td { padding: 5px 6px; border-bottom: 1px solid #eee; }
        .badge-active { color: #198754; font-weight: bold; }
        .badge-inactive { color: #6c757d; }
    </style>
</head>
<body>

    <h2>Şirket Listesi</h2>
    <div class="meta">
        HRV1 — {{ now()->format('d.m.Y H:i') }} · Toplam {{ $companies->count() }} kayıt
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Şirket Adı</th>
                <th>Marka</th>
                <th>Kod</th>
                <th>Vergi No</th>
                <th>Vergi Dairesi</th>
                <th>Tür</th>
                <th>E-posta</th>
                <th>Telefon</th>
                <th>Şehir</th>
                <th>Ülke</th>
                <th>Üst Şirket</th>
                <th>Para Birimi</th>
                <th>Dil</th>
                <th>Durum</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($companies as $company)
                @php
                    $legalFormMap = [
                        'limited' => 'Ltd. Şti.',
                        'joint'   => 'A.Ş.',
                        'sole'    => 'Şahıs',
                        'other'   => 'Diğer',
                    ];
                @endphp
                <tr>
                    <td>{{ $company->company_id }}</td>
                    <td>{{ $company->company_name }}</td>
                    <td>{{ $company->brand_name ?? '-' }}</td>
                    <td>{{ $company->company_code ?? '-' }}</td>
                    <td>{{ $company->tax_number ?? '-' }}</td>
                    <td>{{ $company->tax_office ?? '-' }}</td>
                    <td>{{ $legalFormMap[$company->legal_form] ?? $company->legal_form }}</td>
                    <td>{{ $company->email }}</td>
                    <td>{{ $company->phone ?? '-' }}</td>
                    <td>{{ $company->city ?? '-' }}</td>
                    <td>{{ $company->country ?? '-' }}</td>
                    <td>{{ $company->parent?->company_name ?? '-' }}</td>
                    <td>{{ $company->currency }}</td>
                    <td>{{ strtoupper($company->language) }}</td>
                    <td class="{{ $company->getRawOriginal('is_active') === 'active' ? 'badge-active' : 'badge-inactive' }}">
                        {{ $company->getRawOriginal('is_active') === 'active' ? 'Aktif' : 'Pasif' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

</body>
</html>
