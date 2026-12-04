<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Çalışan Listesi</title>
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

    <h2>Çalışan Listesi</h2>
    <div class="meta">
        HRV1 — {{ now()->format('d.m.Y H:i') }} · Toplam {{ $employees->count() }} kayıt
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Çalışan No</th>
                <th>Ad</th>
                <th>Soyad</th>
                <th>Şirket</th>
                <th>İstihdam Türü</th>
                <th>Yaka</th>
                <th>İşe Giriş</th>
                <th>E-posta</th>
                <th>Telefon</th>
                <th>Durum</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($employees as $emp)
                @php
                    $employmentMap = [
                        'full_time'  => 'Tam Zamanlı',
                        'part_time'  => 'Yarı Zamanlı',
                        'contract'   => 'Sözleşmeli',
                        'intern'     => 'Stajyer',
                        'temporary'  => 'Geçici',
                    ];
                    $collarMap = [
                        'white'     => 'Beyaz Yaka',
                        'blue'      => 'Mavi Yaka',
                        'no_collar' => 'Diğer',
                    ];
                @endphp
                <tr>
                    <td>{{ $emp->id }}</td>
                    <td>{{ $emp->employee_id }}</td>
                    <td>{{ $emp->first_name }}</td>
                    <td>{{ $emp->sur_name }}</td>
                    <td>{{ $emp->company?->company_name ?? '-' }}</td>
                    <td>{{ $employmentMap[$emp->employment_type] ?? $emp->employment_type }}</td>
                    <td>{{ $collarMap[$emp->collar_id] ?? $emp->collar_id }}</td>
                    <td>{{ $emp->hired_on?->format('d.m.Y') ?? '-' }}</td>
                    <td>{{ $emp->email ?? '-' }}</td>
                    <td>{{ $emp->phone_cell ?? '-' }}</td>
                    <td class="{{ $emp->getRawOriginal('is_active') === 'active' ? 'badge-active' : 'badge-inactive' }}">
                        {{ $emp->getRawOriginal('is_active') === 'active' ? 'Aktif' : 'Pasif' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

</body>
</html>
