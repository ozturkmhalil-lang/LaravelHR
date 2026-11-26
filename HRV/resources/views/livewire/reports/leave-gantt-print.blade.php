<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>İzin Gantt — {{ $year }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 11px; margin: 15px; }
        h1 { font-size: 16px; margin-bottom: 4px; }
        .meta { color: #666; font-size: 10px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; }
        th { background: #f0f0f0; font-size: 10px; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 9px; color: #fff; }
        .pending { opacity: 0.55; }
        @media print {
            body { margin: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="no-print" style="margin-bottom:12px;">
        <button onclick="window.print()" style="padding:6px 14px; cursor:pointer;">
            Yazdır / PDF Kaydet
        </button>
    </div>

    <h1>İzin Gantt Raporu — {{ $year }}</h1>
    <div class="meta">
        Oluşturma: {{ now()->format('d.m.Y H:i') }}
        @if($department) · Departman: {{ $department }} @endif
        @if($month) · Ay: {{ $month }} @endif
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:150px;">Çalışan</th>
                <th style="width:70px;">No</th>
                <th style="width:90px;">Departman</th>
                <th>İzin Türü</th>
                <th style="width:80px;">Başlangıç</th>
                <th style="width:80px;">Bitiş</th>
                <th style="width:45px;">Gün</th>
                <th style="width:70px;">Durum</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                @foreach($row['bars'] as $bar)
                    <tr class="{{ $bar['status'] === 'pending' ? 'pending' : '' }}">
                        <td>{{ $row['employee']->first_name }} {{ $row['employee']->sur_name }}</td>
                        <td>{{ $row['employee']->employee_id }}</td>
                        <td>{{ $row['employee']->main_department_id ?? '—' }}</td>
                        <td>{{ $bar['name'] }}</td>
                        <td>{{ $bar['start'] }}</td>
                        <td>{{ $bar['end'] ?? $bar['start'] }}</td>
                        <td>{{ $bar['days'] }}</td>
                        <td>
                            <span class="badge" style="background:{{ $bar['color'] }};">
                                {{ $bar['status'] === 'approved' ? 'Onaylı' : 'Bekliyor' }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="8" style="text-align:center; color:#888;">Kayıt bulunamadı.</td></tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>
