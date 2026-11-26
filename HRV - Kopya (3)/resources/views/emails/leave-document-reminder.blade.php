<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>İzin Belgesi Hatırlatması</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color:#333; line-height:1.6; padding:20px;">

    <h2 style="color:#4A6CF7; margin-bottom:20px;">Islak İmzalı İzin Belgesi Hatırlatması</h2>

    <p>Sayın <strong>{{ $leave->employee->first_name ?? '' }} {{ $leave->employee->sur_name ?? '' }}</strong>,</p>

    <p>
        Aşağıda bilgileri yer alan izin talebiniz yöneticiniz tarafından onaylanmıştır.
        Ancak <strong>ıslak imzalı izin belgesi</strong> İnsan Kaynakları birimimize henüz ulaşmamıştır.
    </p>

    <table style="border-collapse:collapse; margin:20px 0; width:100%; max-width:600px;">
        <tr>
            <td style="border:1px solid #ddd; padding:8px 12px; background:#f8f9fa; font-weight:bold; width:40%;">İzin Türü</td>
            <td style="border:1px solid #ddd; padding:8px 12px;">{{ $leave->leaveType->name ?? '-' }}</td>
        </tr>
        <tr>
            <td style="border:1px solid #ddd; padding:8px 12px; background:#f8f9fa; font-weight:bold;">Başlangıç</td>
            <td style="border:1px solid #ddd; padding:8px 12px;">
                {{ \Carbon\Carbon::parse($leave->start_date)->format('d.m.Y') }}
                @if($leave->start_time) {{ \Carbon\Carbon::parse($leave->start_time)->format('H:i') }} @endif
            </td>
        </tr>
        <tr>
            <td style="border:1px solid #ddd; padding:8px 12px; background:#f8f9fa; font-weight:bold;">Bitiş</td>
            <td style="border:1px solid #ddd; padding:8px 12px;">
                {{ $leave->end_date ? \Carbon\Carbon::parse($leave->end_date)->format('d.m.Y') : '-' }}
                @if($leave->end_time) {{ \Carbon\Carbon::parse($leave->end_time)->format('H:i') }} @endif
            </td>
        </tr>
        <tr>
            <td style="border:1px solid #ddd; padding:8px 12px; background:#f8f9fa; font-weight:bold;">Süre</td>
            <td style="border:1px solid #ddd; padding:8px 12px;">{{ $leave->duration }} gün</td>
        </tr>
    </table>

    <p>
        İzin belgenizi en kısa sürede İnsan Kaynakları birimine teslim etmeniz rica olunur.
        Belge teslim edilmediği takdirde izin kaydınız kesinleşmeyecektir.
    </p>

    <p style="margin-top:30px; color:#888; font-size:13px;">
        Bu e-posta otomatik olarak gönderilmiştir. Lütfen yanıtlamayınız.
    </p>

</body>
</html>
