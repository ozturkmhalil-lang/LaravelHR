@php
$isBasTarihi = '';
$isBasGun = '';
if (($leave->leaveType->unit ?? 'day') !== 'hour') {
    $bitis = $leave->end_date ? \Carbon\Carbon::parse($leave->end_date) : \Carbon\Carbon::parse($leave->start_date);
    $isBas = $bitis->copy()->addDay();
    $holidays = \App\Models\Holiday::where('is_active', true)->pluck('date')->map(function($d) {
        return \Carbon\Carbon::parse($d)->format('Y-m-d');
    })->toArray();
    while ($isBas->isWeekend() || in_array($isBas->format('Y-m-d'), $holidays)) {
        $isBas->addDay();
    }
    $gunler = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
    $isBasTarihi = $isBas->format('d.m.Y');
    $isBasGun = $gunler[$isBas->dayOfWeek];
}
@endphp
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>İzin Belgesi</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'DejaVu Sans', Arial, sans-serif;
        }
        body {
            color: #333;
            font-size: 12px;
            line-height: 1.5;
        }
        .page {
            width: 160mm;
            margin: 20mm auto 0 auto;
        }
        .header {
            display: table;
            width: 100%;
            border-bottom: 3px solid #4A6CF7;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header .logo-cell {
            display: table-cell;
            width: 80px;
            vertical-align: middle;
        }
        .header .logo-cell img {
            width: 70px;
            height: 70px;
            object-fit: contain;
        }
        .header .title-cell {
            display: table-cell;
            vertical-align: middle;
            padding-left: 15px;
        }
        .header h1 {
            font-size: 20px;
            color: #4A6CF7;
        }
        .doc-info {
            display: table;
            width: 100%;
            margin-bottom: 15px;
            font-size: 11px;
            color: #888;
        }
        .doc-info .left {
            display: table-cell;
            text-align: left;
        }
        .doc-info .right {
            display: table-cell;
            text-align: right;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .info-table td {
            padding: 6px 10px;
            border: 1px solid #ddd;
            font-size: 12px;
        }
        .info-table td:first-child {
            background-color: #f8f9fa;
            font-weight: bold;
            width: 30%;
            color: #555;
        }
        .reason-box {
            background-color: #f8f9fa;
            border-left: 4px solid #4A6CF7;
            padding: 8px 12px;
            margin-bottom: 15px;
        }
        .reason-box .label {
            font-weight: bold;
            color: #555;
            margin-bottom: 3px;
            font-size: 11px;
        }
        .reason-box .value {
            color: #333;
            font-size: 12px;
        }
        .content-section {
            margin-bottom: 15px;
        }
        .content-section p {
            margin-bottom: 8px;
            text-align: justify;
            font-size: 12px;
            line-height: 1.6;
        }
        .signatures {
            display: table;
            width: 100%;
            margin-top: 35px;
        }
        .signature-box {
            display: table-cell;
            width: 33.33%;
            text-align: center;
        }
        .signature-box .role {
            font-weight: bold;
            font-size: 11px;
            color: #555;
            margin-bottom: 35px;
        }
        .signature-box .line {
            border-top: 1px solid #999;
            padding-top: 5px;
            font-size: 10px;
            color: #777;
        }
        .signature-box .name {
            font-size: 11px;
            color: #333;
            margin-bottom: 2px;
        }
        .footer {
            margin-top: 25px;
            text-align: center;
            font-size: 9px;
            color: #aaa;
            border-top: 1px solid #eee;
            padding-top: 8px;
        }
        .badge-approved {
            display: inline-block;
            background-color: #d4edda;
            color: #155724;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="header">
            <div class="logo-cell">
                @if($leave->employee->company && $leave->employee->company->logo)
                    <img src="{{ public_path('storage/' . $leave->employee->company->logo) }}" alt="Logo">
                @endif
            </div>
            <div class="title-cell">
                <h1>İZİN BELGESİ</h1>
            </div>
        </div>
        <div class="doc-info">
            <div class="left">
                <strong>Belge No:</strong> #{{ str_pad($leave->leave_id, 6, '0', STR_PAD_LEFT) }}
            </div>
            <div class="right">
                <strong>Tarih:</strong> {{ \Carbon\Carbon::now()->format('d.m.Y') }}
            </div>
        </div>

        <table class="info-table">
            <tr>
                <td>Adı Soyadı</td>
                <td>{{ $leave->employee->first_name ?? '' }} {{ $leave->employee->middle_name ?? '' }} {{ $leave->employee->sur_name ?? '' }}</td>
            </tr>
            <tr>
                <td>Şirket</td>
                <td>{{ $leave->employee->company->company_name ?? '-' }}</td>
            </tr>
            <tr>
                <td>Departman</td>
                <td>{{ $leave->employee->main_department_id ?: '-' }}</td>
            </tr>
            <tr>
                <td>Görev</td>
                <td>{{ $leave->employee->jobTitle?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td>İzin Türü</td>
                <td>{{ $leave->leaveType->name ?? '-' }}</td>
            </tr>
            <tr>
                <td>Başlangıç Tarihi</td>
                <td>
                    @if($leave->start_time)
                        {{ \Carbon\Carbon::parse($leave->start_date)->format('d.m.Y') }} - {{ \Carbon\Carbon::parse($leave->start_time)->format('H:i') }}
                    @else
                        {{ \Carbon\Carbon::parse($leave->start_date)->format('d.m.Y') }}
                    @endif
                </td>
            </tr>
            <tr>
                <td>Bitiş Tarihi</td>
                <td>
                    @if($leave->end_date)
                        @if($leave->end_time)
                            {{ \Carbon\Carbon::parse($leave->end_date)->format('d.m.Y') }} - {{ \Carbon\Carbon::parse($leave->end_time)->format('H:i') }}
                        @else
                            {{ \Carbon\Carbon::parse($leave->end_date)->format('d.m.Y') }}
                        @endif
                    @elseif($leave->end_time)
                        {{ \Carbon\Carbon::parse($leave->start_date)->format('d.m.Y') }} - {{ \Carbon\Carbon::parse($leave->end_time)->format('H:i') }}
                    @else
                        -
                    @endif
                </td>
            </tr>
            <tr>
                <td>Toplam Süre</td>
                <td>
                    @if(($leave->leaveType->unit ?? 'day') === 'hour')
                        {{ round(\Carbon\Carbon::parse($leave->start_time)->diffInMinutes(\Carbon\Carbon::parse($leave->end_time)) / 60, 1) }} Saat
                    @else
                        {{ $leave->duration }} Gün
                    @endif
                </td>
            </tr>
            @if($isBasTarihi)
            <tr>
                <td>İş Başı Tarihi</td>
                <td>{{ $isBasTarihi }} ({{ $isBasGun }})</td>
            </tr>
            @endif
            <tr>
                <td>İzinde Bulunulacak Yer</td>
                <td>{{ $leave->location ?? '-' }}</td>
            </tr>
            <tr>
                <td>Durum</td>
                <td><span class="badge-approved">✓ ONAYLANDI</span></td>
            </tr>
            <tr>
                <td>Onaylayan</td>
                <td>{{ $leave->approver->first_name ?? '' }} {{ $leave->approver->sur_name ?? '' }}</td>
            </tr>
            <tr>
                <td>Onay Tarihi</td>
                <td>{{ $leave->approved_at ? \Carbon\Carbon::parse($leave->approved_at)->format('d.m.Y H:i') : '-' }}</td>
            </tr>
        </table>

        @if($leave->reason)
        <div class="reason-box">
            <div class="label">İzin Açıklaması:</div>
            <div class="value">{{ $leave->reason }}</div>
        </div>
        @endif

        <div class="content-section">
            <p>
                Yukarıda bilgileri belirtilen çalışanın {{ ($leave->leaveType->unit ?? 'day') === 'hour' ? round(\Carbon\Carbon::parse($leave->start_time)->diffInMinutes(\Carbon\Carbon::parse($leave->end_time)) / 60, 1) . ' saat' : $leave->duration . ' gün' }} süreyle
                {{ $leave->leaveType->name ?? 'izin' }} kullanması onaylanmıştır. Çalışan izin bitiminde göreve başlayacaktır.
            </p>
        </div>

        <div class="signatures">
            <div class="signature-box">
                <div class="role">İzin Sahibi</div>
                <div class="line">
                    <div class="name">{{ $leave->employee->first_name ?? '' }} {{ $leave->employee->sur_name ?? '' }}</div>
                    Adı Soyadı / İmza
                </div>
            </div>
            <div class="signature-box">
                <div class="role">Onaylayan Yönetici</div>
                <div class="line">
                    <div class="name">{{ $leave->approver->first_name ?? '' }} {{ $leave->approver->sur_name ?? '' }}</div>
                    Adı Soyadı / İmza
                </div>
            </div>
            <div class="signature-box">
                <div class="role">İnsan Kaynakları</div>
                <div class="line">
                    <div class="name">&nbsp;</div>
                    Adı Soyadı / İmza
                </div>
            </div>
        </div>

        <div class="footer">
            <p>Bu belge {{ \Carbon\Carbon::now()->format('d.m.Y H:i') }} tarihinde otomatik olarak oluşturulmuştur. Belge No: #{{ str_pad($leave->leave_id, 6, '0', STR_PAD_LEFT) }}</p>
        </div>
    </div>
</body>
</html>
