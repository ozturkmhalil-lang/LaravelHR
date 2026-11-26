<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Eksik Belge Hatırlatması</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color:#333; line-height:1.6; padding:20px;">

    <h2 style="color:#4A6CF7; margin-bottom:20px;">{{ $typeTitle }} — Eksik Belge Hatırlatması</h2>

    <p>Sayın <strong>{{ $employee->first_name }} {{ $employee->sur_name }}</strong>,</p>

    <p>
        Aşağıdaki belgeler henüz tamamlanmamış olarak görünmektedir.
        En kısa sürede İnsan Kaynakları birimimizle iletişime geçmeniz rica olunur.
    </p>

    <table style="border-collapse:collapse; margin:20px 0; width:100%; max-width:600px;">
        <thead>
            <tr>
                <th style="border:1px solid #ddd; padding:8px 12px; background:#f8f9fa; text-align:left; width:40px;">#</th>
                <th style="border:1px solid #ddd; padding:8px 12px; background:#f8f9fa; text-align:left;">Belge</th>
                <th style="border:1px solid #ddd; padding:8px 12px; background:#f8f9fa; text-align:left; width:100px;">Zorunlu</th>
            </tr>
        </thead>
        <tbody>
            @foreach($missingItems as $i => $item)
                <tr>
                    <td style="border:1px solid #ddd; padding:8px 12px;">{{ $i + 1 }}</td>
                    <td style="border:1px solid #ddd; padding:8px 12px;">{{ $item->name }}</td>
                    <td style="border:1px solid #ddd; padding:8px 12px;">
                        {{ $item->is_required ? 'Evet' : 'Hayır' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p style="margin-top:20px;">
        Toplam <strong>{{ $missingItems->count() }}</strong> kalem eksik görünmektedir.
    </p>

    <p style="margin-top:30px; color:#888; font-size:13px;">
        Bu e-posta otomatik olarak gönderilmiştir. Lütfen yanıtlamayınız.
    </p>

</body>
</html>
