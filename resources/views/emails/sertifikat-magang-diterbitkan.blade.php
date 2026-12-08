<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sertifikat Magang</title>
</head>
<body>
    <p>Yth. {{ $namaPeserta }},</p>

    <p>Sertifikat magang Anda telah diterbitkan dengan informasi berikut:</p>
    <ul>
        <li>Nomor sertifikat: {{ $nomorSertifikat }}</li>
        <li>Tanggal terbit: {{ $tanggalTerbit }}</li>
    </ul>

    <p>
        Untuk membuka dokumen Surat Penerimaan, gunakan tautan berikut:
        <a href="{{ $urlSuratPenerimaan }}">Buka Surat Penerimaan (PDF)</a>
    </p>
</body>
</html>
