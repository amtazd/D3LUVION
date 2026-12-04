<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DL-VN Public Monitoring</title>
</head>
<body>
    <nav>
        <strong>DL-VN Public Monitor</strong> |
        @if(session()->has('user_id'))
            <a href="{{ route('monitoring') }}">Masuk ke Dashboard Staf</a>
        @else
            <a href="{{ route('login') }}">Login Staf</a>
        @endif
    </nav>

    <main>
        <h1>Halaman Monitoring Publik (Read-Only)</h1>
        <p>Data status sistem ditampilkan di sini tanpa akses ubah/hapus.</p>
    </main>
</body>
</html>