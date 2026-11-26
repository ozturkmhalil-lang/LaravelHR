<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <h2>Merhaba {{ $employeeName }},</h2>
    <p>Yöneticiniz tarafından şifrenizi sıfırlama talebinde bulunuldu.</p>
    <p>Yeni şifrenizi belirlemek için aşağıdaki butona tıklayın:</p>
    <p>
        <a href="{{ $url }}" style="background-color: #4F46E5; color: #fff; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;">
            Yeni Şifre Belirle
        </a>
    </p>
    <p>Eğer buton çalışmıyorsa, aşağıdaki linki kopyalayıp tarayıcınıza yapıştırın:</p>
    <p style="word-break: break-all; color: #4F46E5;">{{ $url }}</p>
    <p>Bu linki siz istemediyseniz bu e-postayı yok sayabilirsiniz.</p>
    <hr>
    <p style="font-size: 12px; color: #888;">HR Vision İnsan Kaynakları Sistemi</p>
</body>
</html>
