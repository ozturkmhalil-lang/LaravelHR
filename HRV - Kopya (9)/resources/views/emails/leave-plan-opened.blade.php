<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yıllık İzin Planı</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color:#333; line-height:1.6; padding:20px;">

    <h2 style="color:#4A6CF7;">{{ $period->title }}</h2>

    <p>Sayın çalışanımız,</p>

    <p>
        <strong>{{ $period->year }}</strong> yılı izin planı girişi başlamıştır.
        Lütfen aşağıdaki tarihler arasında plan tercihlerinizi sisteme giriniz.
    </p>

    <table style="border-collapse:collapse; margin:20px 0;">
        <tr>
            <td style="padding:8px 16px; background:#f8f9fa; border:1px solid #ddd;"><strong>Başlangıç</strong></td>
            <td style="padding:8px 16px; border:1px solid #ddd;">{{ $period->opens_at->format('d.m.Y') }}</td>
        </tr>
        <tr>
            <td style="padding:8px 16px; background:#f8f9fa; border:1px solid #ddd;"><strong>Bitiş</strong></td>
            <td style="padding:8px 16px; border:1px solid #ddd;">{{ $period->closes_at->format('d.m.Y') }}</td>
        </tr>
    </table>

    @if($period->description)
        <p>{{ $period->description }}</p>
    @endif

    <p>
        Plan girişi için sisteme giriş yapınız:
        <a href="{{ url('my-leave-plan') }}" style="color:#4A6CF7;">İzin Planı Sayfası</a>
    </p>

    <p style="margin-top:30px; color:#888; font-size:13px;">
        Bu e-posta otomatik olarak gönderilmiştir. Lütfen yanıtlamayınız.
    </p>

</body>
</html>
