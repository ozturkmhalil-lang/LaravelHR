<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Veritabanı Bağlantısı Yok</title>
    <link rel="stylesheet" href="{{ asset('build/css/bootstrap.min.css') }}">
</head>
<body class="bg-light">
    <div class="container d-flex align-items-center justify-content-center" style="min-height:100vh;">
        <div class="card shadow-sm" style="max-width:520px;">
            <div class="card-body text-center p-4">
                <div class="mb-3" style="font-size:3rem;">⚠️</div>
                <h4 class="mb-3">Veritabanına bağlanılamıyor</h4>
                <p class="text-muted mb-4">
                    Uygulama şu anda veritabanı sunucusuna erişemiyor.
                    Lütfen sistem yöneticinize başvurun veya birkaç dakika sonra tekrar deneyin.
                </p>
                <a href="{{ url('/') }}" class="btn btn-primary">Tekrar Dene</a>
            </div>
        </div>
    </div>
</body>
</html>
