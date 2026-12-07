@php
    $peserta = $pengajuan->peserta;
    $penilaian = $pengajuan->penilaian;
    $logbook = $pengajuan->logbook;
    $laporan = $pengajuan->laporanAkhir;
    $fotoUrl = $peserta?->foto_profil_url;
    $namaAdmin = $admin->nama ?? 'Admin UPT TIKP';
    $tanggalMulai = $pengajuan->tanggal_mulai ?? $pengajuan->periode?->tanggal_mulai;
    $tanggalSelesai = $pengajuan->tanggal_selesai ?? $pengajuan->periode?->tanggal_selesai;
    $formatTanggal = fn ($tanggal, $format = 'd M Y') => $tanggal
        ? \Illuminate\Support\Carbon::parse($tanggal)->locale('id')->translatedFormat($format)
        : '-';
    $formatUkuran = function ($ukuran) {
        if (!$ukuran) {
            return '-';
        }

        return $ukuran >= 1048576
            ? number_format($ukuran / 1048576, 2) . ' MB'
            : number_format($ukuran / 1024, 0) . ' KB';
    };
    $durasiBulan = ($tanggalMulai && $tanggalSelesai)
        ? (int) floor(\Illuminate\Support\Carbon::parse($tanggalMulai)->diffInMonths(
            \Illuminate\Support\Carbon::parse($tanggalSelesai)
        ))
        : null;
    $durasi = $durasiBulan !== null ? $durasiBulan . ' bulan' : '-';
    $jenjang = strtoupper((string) ($peserta?->jenjang_pendidikan ?? ''));
    $kodeRegistrasi = $pengajuan->nomor_registrasi
        ?? $pengajuan->kode_registrasi
        ?? ('REG-' . now()->year . '-' . str_pad((string) $pengajuan->id_pengajuan, 4, '0', STR_PAD_LEFT));
    $labelJenjang = match ($jenjang) {
        'MAHASISWA', 'S1' => 'S1 Sarjana',
        'SMK' => 'SMK',
        default => $peserta?->jenjang_pendidikan ?? '-',
    };
    $predikatOptions = [
        'A (Sangat Baik)',
        'B (Baik)',
        'C (Cukup)',
        'D (Kurang)',
    ];
    $nilaiTersimpan = (bool) $penilaian;
    $laporanTersedia = $laporan && $laporan->file_path;

    $icons = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="10" cy="7" r="4"></circle><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path>',
        'doc' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"></path><path d="M14 3v5h5M9 13h6M9 17h6"></path>',
        'badge' => '<circle cx="12" cy="8" r="6"></circle><path d="m8 13-1 8 5-3 5 3-1-8"></path>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"></path><path d="M3 3v5h5M12 7v5l3 2"></path>',
        'help' => '<circle cx="12" cy="12" r="9"></circle><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 1-1 1.7"></path><circle cx="12" cy="17" r=".5"></circle>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><path d="m16 17 5-5-5-5M21 12H9"></path>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"></path>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M9 15h6"></path>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"></path><circle cx="12" cy="12" r="3"></circle>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><path d="m7 10 5 5 5-5M12 15V3"></path>',
        'user' => '<circle cx="12" cy="8" r="4"></circle><path d="M5 21v-2a7 7 0 0 1 14 0v2z"></path>',
        'check' => '<path d="m5 12 4 4L19 6"></path>',
        'trash' => '<path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"></path>',
    ];
    $svg = fn ($name) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($icons[$name] ?? '').'</svg>';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0a56d6">
    <title>Detail Penerbitan Sertifikat | Admin UPT TIKP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        :root {
            --blue: #0b3d9e;
            --blue2: #0a56d6;
            --blue-hover: #0847b5;
            --text: #20212b;
            --muted: #687083;
            --border: #e0e4ec;
            --bg: #f7f6ff;
            --green: #16834a;
            --sidebar-w: 276px;
        }
        html { -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: Inter, Arial, Helvetica, sans-serif;
            font-size: 13px;
            -webkit-font-smoothing: antialiased;
        }
        body.menu-open { overflow: hidden; }
        a { color: inherit; text-decoration: none; }
        button, input, select, textarea { font: inherit; }
        .app { display: grid; grid-template-columns: var(--sidebar-w) minmax(0, 1fr); min-height: 100vh; }
        .sidebar {
            position: sticky; top: 0; display: flex; flex-direction: column;
            height: 100vh; padding: 22px 14px 28px; overflow: hidden;
            background: linear-gradient(180deg, #0a5be0 0%, #0050cf 100%); color: #fff;
        }
        .sidebar::before, .sidebar::after {
            content: ""; position: absolute; border-radius: 50%;
            background: rgba(255,255,255,.07); pointer-events: none;
        }
        .sidebar::before { top: 96px; right: -74px; width: 220px; height: 220px; }
        .sidebar::after { bottom: -72px; left: -72px; width: 340px; height: 340px; }
        .sidebar > * { position: relative; z-index: 1; }
        .brand { display: flex; align-items: center; gap: 10px; padding: 0 7px; margin-bottom: 25px; }
        .brand-logo { width: 52px; height: 76px; flex: 0 0 auto; object-fit: contain; }
        .brand-title { font-size: 13px; font-weight: 700; line-height: 1.2; }
        .brand-sub { margin-top: 4px; color: rgba(255,255,255,.82); font-size: 10px; line-height: 1.4; }
        .nav, .nav-bottom { display: flex; flex-direction: column; gap: 7px; }
        .nav-link {
            display: flex; align-items: center; gap: 11px; width: 100%;
            padding: 11px 14px; border: 0; border-radius: 9px;
            background: transparent; color: #fff; font-size: 13px; font-weight: 600;
            line-height: 1.25; text-align: left; cursor: pointer;
        }
        .nav-link svg { width: 17px; height: 17px; flex: 0 0 auto; }
        .nav-link:hover { background: rgba(255,255,255,.12); }
        .nav-link.active { background: #fff; color: var(--blue2); box-shadow: 0 2px 6px rgba(0,0,0,.12); }
        .nav-bottom { margin-top: auto; }
        .nav-bottom form { margin: 0; }
        .scrim { display: none; }
        .main { display: flex; flex-direction: column; min-width: 0; min-height: 100vh; }
        .topbar {
            position: relative; z-index: 5; display: flex; align-items: center;
            justify-content: space-between; gap: 12px; min-height: 68px;
            padding: 11px 30px; border-bottom: 1px solid #e8ebf1; background: #fff;
        }
        .topbar-left, .topbar-right, .user, .page-top, .section-head, .doc-row, .doc-actions, .file-preview, .button-row {
            display: flex; align-items: center;
        }
        .topbar-left { gap: 12px; }
        .menu-btn { display: none; align-items: center; justify-content: center; width: 36px; height: 36px; border: 1px solid var(--border); border-radius: 8px; background: #fff; color: var(--text); }
        .menu-btn svg { width: 18px; height: 18px; }
        .topbar-title { margin: 0; color: #27324a; font-size: 14px; font-weight: 700; }
        .topbar-sub { margin: 3px 0 0; color: #8590a3; font-size: 9px; font-weight: 600; letter-spacing: .08em; }
        .user { gap: 10px; }
        .user-info { text-align: right; }
        .user-name { font-size: 11px; font-weight: 700; }
        .user-role { margin-top: 3px; color: var(--muted); font-size: 9px; }
        .avatar-small { display: grid; place-items: center; width: 32px; height: 32px; border-radius: 50%; background: var(--blue2); color: #fff; font-weight: 700; }
        .content { width: min(100%, 1280px); margin: 0 auto; padding: 24px 30px 34px; }
        .page-top { justify-content: space-between; gap: 16px; margin-bottom: 15px; }
        .back-link { display: inline-flex; align-items: center; gap: 7px; color: #657187; font-size: 11px; font-weight: 600; }
        .back-link:hover { color: var(--blue2); }
        .back-link svg { width: 14px; height: 14px; }
        .page-title { margin: 12px 0 5px; font-size: 21px; line-height: 1.25; letter-spacing: -.025em; }
        .page-description { margin: 0; color: var(--muted); font-size: 11px; line-height: 1.6; }
        .flash, .error-summary { margin: 0 0 13px; padding: 11px 13px; border: 1px solid; border-radius: 8px; font-size: 12px; }
        .flash { border-color: #b7e5c8; background: #effaf3; color: #166534; }
        .error-summary { border-color: #fecaca; background: #fef2f2; color: #b91c1c; }
        .panel {
            margin-top: 13px; padding: 18px 20px; border: 1px solid #e6e8ed;
            border-radius: 10px; background: #fff; box-shadow: 0 3px 12px rgba(23,37,66,.035);
        }
        .section-head { justify-content: space-between; gap: 10px; margin-bottom: 12px; }
        .section-title-wrap { min-width: 0; }
        .eyebrow {
            display: inline-flex; align-items: center; gap: 5px; margin-bottom: 8px;
            padding: 4px 7px; border-radius: 4px; background: #f0f2f5;
            color: #576072; font-size: 8px; font-weight: 800; letter-spacing: .035em;
            text-transform: uppercase;
        }
        .eyebrow svg { width: 10px; height: 10px; }
        .section-title { margin: 0; font-size: 14px; font-weight: 700; }
        .section-description { margin: 4px 0 0; color: var(--muted); font-size: 10px; line-height: 1.55; }
        .status {
            display: inline-flex; align-items: center; gap: 5px; flex: 0 0 auto;
            padding: 5px 9px; border-radius: 999px; background: #e6f5ec;
            color: #18804c; font-size: 9px; font-weight: 700;
        }
        .status.pending { background: #fff5e8; color: #a45b08; }
        .status svg { width: 11px; height: 11px; }
        .participant-card { display: grid; grid-template-columns: minmax(240px, 1.25fr) minmax(100px, .55fr) minmax(140px, .8fr) minmax(250px, 1.35fr); gap: 10px; align-items: stretch; }
        .participant-identity { display: flex; align-items: center; gap: 11px; min-width: 0; }
        .participant-photo {
            display: grid; place-items: center; width: 43px; height: 43px; flex: 0 0 auto;
            overflow: hidden; border-radius: 50%; background: #eef4ff; color: var(--blue2);
        }
        .participant-photo img { width: 100%; height: 100%; object-fit: cover; }
        .participant-photo svg { width: 21px; height: 21px; }
        .participant-name { margin: 0 0 5px; font-size: 13px; font-weight: 700; }
        .participant-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 5px; color: var(--muted); font-size: 9px; }
        .meta-chip { padding: 3px 6px; border: 1px solid #e7eaf0; border-radius: 999px; background: #f8f9fb; }
        .participant-fact { padding: 9px 10px; border-radius: 6px; background: #f7f8fa; }
        .fact-label { display: block; margin-bottom: 5px; color: #788196; font-size: 8px; font-weight: 700; text-transform: uppercase; }
        .fact-value { display: block; font-size: 10px; font-weight: 700; line-height: 1.4; }
        .registration { margin-top: 7px; color: #7a8394; font-size: 9px; }
        .doc-row {
            gap: 11px; min-height: 50px; padding: 9px 10px; border: 1px solid #e7eaf0;
            border-radius: 7px; background: #fafbfc;
        }
        .doc-icon { display: grid; place-items: center; width: 29px; height: 29px; flex: 0 0 auto; border-radius: 6px; background: #eaf2ff; color: var(--blue2); }
        .doc-icon svg { width: 16px; height: 16px; }
        .doc-info { flex: 1 1 auto; min-width: 0; }
        .doc-name { overflow: hidden; color: #2b3140; font-size: 10px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
        .doc-meta { margin-top: 4px; color: #8790a0; font-size: 8px; }
        .doc-actions { gap: 7px; flex: 0 0 auto; }
        .button {
            display: inline-flex; align-items: center; justify-content: center; gap: 5px;
            min-height: 31px; padding: 7px 10px; border: 1px solid #e0e4ec;
            border-radius: 6px; background: #fff; color: #40495a;
            font-size: 9px; font-weight: 700; cursor: pointer; white-space: nowrap;
        }
        .button svg { width: 12px; height: 12px; }
        .button:hover { background: #f6f8fb; }
        .button-primary { border-color: var(--blue2); background: var(--blue2); color: #fff; }
        .button-primary:hover { border-color: var(--blue-hover); background: var(--blue-hover); }
        .button-primary:disabled { border-color: #aab8d2; background: #aab8d2; cursor: not-allowed; }
        .button-link { border: 0; background: transparent; color: var(--blue2); padding-right: 0; }
        .empty-doc { padding: 12px; border: 1px dashed #dfe3eb; border-radius: 7px; color: #788196; font-size: 10px; }
        .field-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .field { min-width: 0; }
        .field label { display: block; margin-bottom: 6px; color: #424a5a; font-size: 9px; font-weight: 700; }
        .required { color: #d42d39; }
        .control {
            display: block; width: 100%; min-height: 33px; padding: 8px 10px;
            border: 1px solid #dfe3ea; border-radius: 6px; outline: none;
            background: #fff; color: #343b49; font-size: 10px;
        }
        .control:focus { border-color: #7aa8f5; box-shadow: 0 0 0 2px rgba(10,86,214,.1); }
        [hidden] { display: none !important; }
        textarea.control { min-height: 41px; resize: vertical; }
        .control-row { display: flex; gap: 7px; }
        .control-row .control { flex: 1; min-width: 0; }
        .score-actions { display: flex; justify-content: flex-end; margin-top: 10px; }
        .certificate-number { margin-bottom: 12px; }
        .date-signer { margin-bottom: 12px; }
        .upload-label { margin-bottom: 7px; }
        .upload-input { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; clip-path: inset(50%); }
        .file-preview {
            gap: 9px; min-height: 50px; padding: 9px 10px; border: 1px solid #dfe6f2;
            border-radius: 7px; background: #fafbfc;
        }
        .file-placeholder { flex: 1; color: #8790a0; font-size: 9px; }
        .file-preview .doc-info { flex: 1; }
        .file-tool { display: inline-grid; place-items: center; width: 26px; height: 26px; border: 0; background: transparent; color: #7c8799; cursor: pointer; }
        .file-tool svg { width: 14px; height: 14px; }
        .file-hint { margin: 5px 0 0; color: #7c8799; font-size: 8px; }
        .checkbox-row {
            display: flex; align-items: flex-start; gap: 8px; margin-top: 12px;
            padding: 10px; border: 1px solid #e6e9ef; border-radius: 6px; background: #fafbfc;
        }
        .checkbox-row input { margin: 1px 0 0; accent-color: var(--blue2); }
        .checkbox-row label { color: #515a6c; font-size: 9px; line-height: 1.45; }
        .publish { width: 100%; min-height: 38px; margin-top: 12px; font-size: 10px; }
        .publish-note { margin: 7px 0 0; color: #8a92a1; font-size: 8px; text-align: center; }
        .field-error { margin-top: 5px; color: #b91c1c; font-size: 9px; }
        .menu-open .scrim { display: block; }
        @media (max-width: 1050px) {
            :root { --sidebar-w: 235px; }
            .content { padding-right: 22px; padding-left: 22px; }
            .participant-card { grid-template-columns: minmax(0, 1.15fr) minmax(0, .55fr) minmax(0, .8fr) minmax(0, 1.35fr); }
        }
        @media (max-width: 950px) {
            .participant-card { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .participant-identity, .participant-fact:last-child { grid-column: 1 / -1; }
        }
        @media (max-width: 800px) {
            .app { display: block; }
            .sidebar { position: fixed; z-index: 20; inset: 0 auto 0 0; width: min(290px, 82vw); height: 100dvh; transform: translateX(-105%); transition: transform .2s ease; box-shadow: 8px 0 24px rgba(12,28,58,.16); }
            .menu-open .sidebar { transform: translateX(0); }
            .scrim { position: fixed; z-index: 19; inset: 0; background: rgba(17,24,39,.38); }
            .menu-btn { display: inline-flex; }
            .topbar { padding-right: 18px; padding-left: 18px; }
            .content { padding: 19px 18px 28px; }
        }
        @media (max-width: 560px) {
            .topbar { min-height: 60px; padding: 9px 13px; }
            .topbar-title { font-size: 12px; }
            .topbar-sub { font-size: 8px; }
            .user-name { max-width: 90px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .user-role { display: none; }
            .content { padding: 16px 12px 24px; }
            .page-title { font-size: 18px; }
            .panel { padding: 14px; }
            .participant-card { grid-template-columns: 1fr; }
            .participant-fact:last-child { grid-column: 1 / -1; }
            .section-head { align-items: flex-start; }
            .section-title { font-size: 13px; }
            .doc-row { align-items: flex-start; flex-wrap: wrap; }
            .doc-info { padding-top: 2px; }
            .doc-actions { width: 100%; padding-left: 39px; }
            .button { min-height: 30px; }
            .field-grid { grid-template-columns: 1fr; gap: 10px; }
            .page-top { align-items: flex-start; flex-direction: column; gap: 2px; }
            .status { font-size: 8px; }
        }
    </style>
</head>
<body>
<div class="app">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <img class="brand-logo" src="{{ asset('images/logo.png') }}" alt="Logo Dinas Pendidikan Jawa Timur" onerror="this.style.display='none'">
            <div>
                <div class="brand-title">Dindik Jatim</div>
                <div class="brand-sub">UPT TIKP</div>
            </div>
        </div>
        <nav class="nav" aria-label="Menu Admin UPT">
            <a href="{{ route('admin-upt.dashboard') }}" class="nav-link">{!! $svg('grid') !!} Dashboard</a>
            <a href="{{ route('admin-upt.wawancara') }}" class="nav-link">{!! $svg('users') !!} Seleksi Wawancara</a>
            <a href="{{ route('admin-upt.surat-penerimaan') }}" class="nav-link">{!! $svg('doc') !!} Hasil &amp; Surat</a>
            <a href="{{ route('admin-upt.sertifikat') }}" class="nav-link active" aria-current="page">{!! $svg('badge') !!} Penerbitan Sertifikat</a>
            <a href="{{ route('admin-upt.riwayat') }}" class="nav-link">{!! $svg('history') !!} Riwayat</a>
        </nav>
        <div class="nav-bottom">
            <a href="{{ route('admin-upt.bantuan') }}" class="nav-link">{!! $svg('help') !!} Bantuan</a>
            <form action="{{ route('petugas.logout') }}" method="POST">
                @csrf
                <button type="submit" class="nav-link">{!! $svg('logout') !!} Keluar</button>
            </form>
        </div>
    </aside>
    <div class="scrim" id="scrim" aria-hidden="true"></div>
    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-btn" id="menu-btn" type="button" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false">{!! $svg('menu') !!}</button>
                <div>
                    <h2 class="topbar-title">Portal Magang Dinas Pendidikan</h2>
                    <p class="topbar-sub">PROVINSI JAWA TIMUR</p>
                </div>
            </div>
            <div class="topbar-right">
                <div class="user">
                    <div class="user-info">
                        <div class="user-name">{{ $namaAdmin }}</div>
                        <div class="user-role">{{ $admin->unit_kerja ?? 'UPT TIKP' }}</div>
                    </div>
                    <div class="avatar-small">{{ collect(preg_split('/\s+/', trim($namaAdmin)))->map(fn ($bagian) => mb_substr($bagian, 0, 1))->take(2)->implode('') }}</div>
                </div>
            </div>
        </header>
        <main class="content">
            @if (session('success'))
                <div class="flash" role="status">{{ session('success') }}</div>
            @endif
            @if (session('warning'))
                <div class="error-summary" role="alert">{{ session('warning') }}</div>
            @endif
            @if ($errors->any())
                <div class="error-summary" role="alert">
                    <strong>Periksa kembali data:</strong>
                    <ul style="margin:5px 0 0;padding-left:17px">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="page-top">
                <div>
                    <a class="back-link" href="{{ route('admin-upt.sertifikat') }}">{!! $svg('history') !!} Kembali ke Daftar Penerbitan Sertifikat</a>
                    <h1 class="page-title">Penerbitan Sertifikat Magang</h1>
                    <p class="page-description">Lihat laporan akhir dan logbook peserta, nilai akhir, lalu terbitkan sertifikat magang.</p>
                </div>
                <span class="status {{ $nilaiTersimpan && $laporanTersedia ? '' : 'pending' }}">
                    {!! $svg($nilaiTersimpan && $laporanTersedia ? 'check' : 'doc') !!}
                    {{ $nilaiTersimpan ? 'Nilai Tersimpan' : 'Menunggu Penilaian' }}
                </span>
            </div>

            <section class="panel" aria-label="Informasi peserta">
                <div class="participant-card">
                    <div class="participant-identity">
                        <div class="participant-photo">
                            @if ($fotoUrl)
                                <img src="{{ $fotoUrl }}" alt="Foto {{ $peserta->nama ?? 'peserta' }}">
                            @else
                                {!! $svg('user') !!}
                            @endif
                        </div>
                        <div style="min-width:0">
                            <h2 class="participant-name">{{ $peserta->nama ?? 'Nama peserta tidak tersedia' }}</h2>
                            <div class="participant-meta">
                                <span class="meta-chip">{{ $labelJenjang }}</span>
                                <span>{{ $peserta->nama_instansi ?? '-' }} · {{ $peserta->jurusan ?? '-' }}</span>
                            </div>
                            <div class="registration">ID Registrasi: {{ $kodeRegistrasi }}</div>
                        </div>
                    </div>
                    <div class="participant-fact">
                        <span class="fact-label">Tujuan Magang</span>
                        <span class="fact-value">{{ $pengajuan->tujuan_magang ?? 'UPT TIKP' }}</span>
                    </div>
                    <div class="participant-fact">
                        <span class="fact-label">Periode Data</span>
                        <span class="fact-value">{{ $pengajuan->periode?->nama_periode ?? '-' }}</span>
                    </div>
                    <div class="participant-fact">
                        <span class="fact-label">Durasi Magang</span>
                        <span class="fact-value">{{ $formatTanggal($tanggalMulai, 'd M Y') }} – {{ $formatTanggal($tanggalSelesai, 'd M Y') }} ({{ $durasi }})</span>
                    </div>
                </div>
            </section>

            <section class="panel">
                <div class="section-head">
                    <div class="section-title-wrap">
                        <span class="eyebrow">{!! $svg('file') !!} Logbook Peserta</span>
                        <h2 class="section-title">Logbook Magang Peserta</h2>
                        <p class="section-description">Satu berkas PDF berisi rekap kegiatan per minggu, diunggah sebelum laporan akhir. Bersifat opsional dan dapat menjadi bahan pertimbangan penilaian.</p>
                    </div>
                    <span class="status">{{ $logbook && $logbook->file_path ? '✓ Opsional · Terunggah' : 'Opsional' }}</span>
                </div>
                @if ($logbook && $logbook->file_path)
                    <div class="doc-row">
                        <div class="doc-icon">{!! $svg('file') !!}</div>
                        <div class="doc-info">
                            <div class="doc-name">{{ $logbook->nama_berkas ?: basename($logbook->file_path) }}</div>
                            <div class="doc-meta">Diunggah {{ $formatTanggal($logbook->tanggal_unggah, 'd M Y, H:i') }} &nbsp;·&nbsp; {{ $formatUkuran($logbook->ukuran_berkas) }} &nbsp;·&nbsp; PDF</div>
                        </div>
                        <div class="doc-actions">
                            <a class="button" href="{{ route('admin-upt.sertifikat.dokumen', [$pengajuan->id_pengajuan, 'logbook', 'lihat']) }}" target="_blank" rel="noopener noreferrer">{!! $svg('eye') !!} Lihat Logbook</a>
                            <a class="button" href="{{ route('admin-upt.sertifikat.dokumen', [$pengajuan->id_pengajuan, 'logbook', 'unduh']) }}">{!! $svg('download') !!} Unduh</a>
                        </div>
                    </div>
                @else
                    <div class="empty-doc">Peserta belum mengunggah logbook. Dokumen ini bersifat opsional.</div>
                @endif
            </section>

            <section class="panel">
                <div class="section-head">
                    <div class="section-title-wrap">
                        <span class="eyebrow">{!! $svg('file') !!} Laporan Akhir Peserta</span>
                        <h2 class="section-title">Laporan Akhir Magang</h2>
                        <p class="section-description">Berkas yang diunggah peserta setelah masa magang berakhir. Periksa laporan sebelum memasukkan nilai akhir.</p>
                    </div>
                    <span class="status">{!! $svg('check') !!} Terunggah</span>
                </div>
                <div class="doc-row">
                    <div class="doc-icon">{!! $svg('file') !!}</div>
                    <div class="doc-info">
                        <div class="doc-name">{{ $laporan->nama_berkas ?: basename($laporan->file_path) }}</div>
                        <div class="doc-meta">Diunggah {{ $formatTanggal($laporan->tanggal_unggah, 'd M Y, H:i') }} &nbsp;·&nbsp; {{ $formatUkuran($laporan->ukuran_berkas) }} &nbsp;·&nbsp; PDF</div>
                    </div>
                    <div class="doc-actions">
                        <a class="button" href="{{ route('admin-upt.sertifikat.dokumen', [$pengajuan->id_pengajuan, 'laporan-akhir', 'lihat']) }}" target="_blank" rel="noopener noreferrer">{!! $svg('eye') !!} Lihat Laporan</a>
                        <a class="button" href="{{ route('admin-upt.sertifikat.dokumen', [$pengajuan->id_pengajuan, 'laporan-akhir', 'unduh']) }}">{!! $svg('download') !!} Unduh</a>
                    </div>
                </div>
            </section>

            <section class="panel">
                <div class="section-head">
                    <div class="section-title-wrap">
                        <span class="eyebrow">{!! $svg('badge') !!} Nilai Akhir</span>
                        <h2 class="section-title">Nilai Akhir Magang</h2>
                        <p class="section-description">Isi setelah memeriksa laporan akhir dan logbook peserta. Sertifikat dapat diterbitkan setelah nilai tersimpan.</p>
                    </div>
                    <span class="status {{ $nilaiTersimpan ? '' : 'pending' }}">
                        {!! $svg($nilaiTersimpan ? 'check' : 'doc') !!}
                        {{ $nilaiTersimpan ? 'Nilai Tersimpan' : 'Belum Disimpan' }}
                    </span>
                </div>
                <form action="{{ route('admin-upt.sertifikat.nilai', $pengajuan->id_pengajuan) }}" method="POST">
                    @csrf
                    <div class="field-grid">
                        <div class="field">
                            <label for="nilai_akhir">Nilai Akhir (0–100) <span class="required">*</span></label>
                            <input class="control" type="number" id="nilai_akhir" name="nilai_akhir" min="0" max="100" step="0.01" value="{{ old('nilai_akhir', $penilaian?->nilai_akhir) }}" required>
                            @error('nilai_akhir')<div class="field-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="field">
                            <label for="predikat">Predikat <span class="required">*</span></label>
                            <select class="control" id="predikat" name="predikat" required>
                                @foreach ($predikatOptions as $predikat)
                                    <option value="{{ $predikat }}" @selected(old('predikat', $penilaian?->predikat ?? $predikatOptions[0]) === $predikat)>{{ $predikat }}</option>
                                @endforeach
                            </select>
                            @error('predikat')<div class="field-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="field" style="grid-column:1/-1">
                            <label for="catatan_penilai">Catatan Penilai</label>
                            <textarea class="control" id="catatan_penilai" name="catatan_penilai" maxlength="5000" placeholder="Catatan penilai untuk peserta">{{ old('catatan_penilai', $penilaian?->catatan_penilai) }}</textarea>
                            @error('catatan_penilai')<div class="field-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="score-actions">
                        <button class="button button-primary" type="submit">{!! $svg('check') !!} Simpan Nilai</button>
                    </div>
                </form>
            </section>

            <section class="panel">
                <div class="section-head">
                    <div class="section-title-wrap">
                        <span class="eyebrow">{!! $svg('file') !!} Sertifikat Magang</span>
                        <h2 class="section-title">Sertifikat Selesai Magang</h2>
                        <p class="section-description">Unggah dokumen resmi bertanda tangan digital TTE BSrE atau cap resmi. Pastikan laporan akhir dan nilai akhir sudah tersimpan sebelum diterbitkan.</p>
                    </div>
                    <span class="status {{ $nilaiTersimpan && $laporanTersedia ? '' : 'pending' }}">
                        {!! $svg($nilaiTersimpan && $laporanTersedia ? 'check' : 'doc') !!}
                        {{ $nilaiTersimpan && $laporanTersedia ? 'Siap Diterbitkan' : 'Menunggu Nilai' }}
                    </span>
                </div>
                <form action="{{ route('admin-upt.sertifikat.terbitkan', $pengajuan->id_pengajuan) }}" method="POST" enctype="multipart/form-data" id="sertifikatForm">
                    @csrf
                    <div class="field certificate-number">
                        <label for="nomor_sertifikat">Nomor Sertifikat <span class="required">*</span></label>
                        <div class="control-row">
                            <input class="control" type="text" id="nomor_sertifikat" name="nomor_sertifikat" value="{{ old('nomor_sertifikat') }}" maxlength="255" required>
                            <button class="button button-link" type="button" id="generateNumber">Generate No. Otomatis</button>
                        </div>
                        @error('nomor_sertifikat')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field-grid date-signer">
                        <div class="field">
                            <label for="tanggal_terbit">Tanggal Sertifikat Terbit <span class="required">*</span></label>
                            <input class="control" type="date" id="tanggal_terbit" name="tanggal_terbit" value="{{ old('tanggal_terbit', now()->toDateString()) }}" required>
                            @error('tanggal_terbit')<div class="field-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="field">
                            <label for="pejabat_penandatangan">Pejabat Penandatangan <span class="required">*</span></label>
                            <input class="control" type="text" id="pejabat_penandatangan" name="pejabat_penandatangan" value="{{ old('pejabat_penandatangan', 'Agus Hariyono, S.Pd., M.Pd.') }}" maxlength="255" required>
                            @error('pejabat_penandatangan')<div class="field-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="field">
                        <label class="upload-label" for="file_sertifikat">Unggah Berkas Sertifikat PDF (TTE BSrE / Cap Resmi) <span class="required">*</span></label>
                        <input class="upload-input" type="file" id="file_sertifikat" name="file_sertifikat" accept=".pdf,application/pdf" required>
                        <div class="file-preview" id="filePreview">
                            <div class="doc-icon">{!! $svg('file') !!}</div>
                            <span class="file-placeholder" id="filePlaceholder">Pilih file sertifikat PDF (maksimal 5 MB)</span>
                            <div class="doc-info" id="selectedFile" hidden>
                                <div class="doc-name" id="selectedFileName"></div>
                                <div class="doc-meta" id="selectedFileMeta"></div>
                            </div>
                            <button class="file-tool" id="previewFile" type="button" aria-label="Lihat file" title="Lihat file" hidden>{!! $svg('eye') !!}</button>
                            <button class="file-tool" id="removeFile" type="button" aria-label="Hapus file" title="Hapus file" hidden>{!! $svg('trash') !!}</button>
                            <button class="button" id="chooseFile" type="button">Pilih PDF</button>
                        </div>
                        <p class="file-hint" id="fileHint">Format PDF, ukuran maksimal 5 MB.</p>
                        @error('file_sertifikat')<div class="field-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="checkbox-row">
                        <input type="checkbox" id="kirim_notifikasi" name="kirim_notifikasi" value="1" @checked(old('kirim_notifikasi', true))>
                        <label for="kirim_notifikasi">Notifikasi email otomatis: sertifikat dapat diunduh di portal peserta dan tautan unduh dikirim ke email peserta.</label>
                    </div>
                    <button class="button button-primary publish" type="submit" @disabled(!$nilaiTersimpan || !$laporanTersedia)>
                        {!! $svg('badge') !!} Terbitkan Sertifikat Sekarang
                    </button>
                    <p class="publish-note">Sertifikat akan langsung dapat diunduh pada portal peserta setelah diterbitkan.</p>
                </form>
            </section>
        </main>
    </div>
</div>
<script>
    (function () {
        function rekomendasiPredikat(nilai) {
            if (!Number.isFinite(nilai) || nilai < 0 || nilai > 100) return null;
            if (nilai >= 85) return 'A (Sangat Baik)';
            if (nilai >= 75) return 'B (Baik)';
            if (nilai >= 60) return 'C (Cukup)';
            return 'D (Kurang)';
        }

        var nilaiInput = document.getElementById('nilai_akhir');
        var predikatInput = document.getElementById('predikat');
        nilaiInput.addEventListener('input', function () {
            if (this.value === '') return;
            var rekomendasi = rekomendasiPredikat(Number(this.value));
            if (rekomendasi) predikatInput.value = rekomendasi;
        });

        var body = document.body;
        var menuButton = document.getElementById('menu-btn');
        var scrim = document.getElementById('scrim');
        if (menuButton && scrim) {
            function setMenuOpen(open) {
                body.classList.toggle('menu-open', open);
                menuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
                menuButton.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
            }
            menuButton.addEventListener('click', function () {
                setMenuOpen(!body.classList.contains('menu-open'));
            });
            scrim.addEventListener('click', function () { setMenuOpen(false); });
        }

        var numberField = document.getElementById('nomor_sertifikat');
        document.getElementById('generateNumber').addEventListener('click', function () {
            var year = new Date().getFullYear();
            numberField.value = 'TIKP/SERT/' + year + '/' + String({{ $pengajuan->id_pengajuan }}).padStart(4, '0');
        });

        var input = document.getElementById('file_sertifikat');
        var choose = document.getElementById('chooseFile');
        var remove = document.getElementById('removeFile');
        var preview = document.getElementById('previewFile');
        var placeholder = document.getElementById('filePlaceholder');
        var selectedFile = document.getElementById('selectedFile');
        var hint = document.getElementById('fileHint');
        var objectUrl = null;
        choose.addEventListener('click', function () { input.click(); });
        input.addEventListener('change', function () {
            var file = input.files[0];
            if (!file) return;
            if (!/\.pdf$/i.test(file.name) || (file.type && file.type !== 'application/pdf')) {
                input.value = '';
                hint.textContent = 'Sertifikat harus berformat PDF.';
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                input.value = '';
                hint.textContent = 'Ukuran file sertifikat tidak boleh lebih dari 5 MB.';
                return;
            }
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = URL.createObjectURL(file);
            placeholder.hidden = true;
            selectedFile.hidden = false;
            document.getElementById('selectedFileName').textContent = file.name;
            document.getElementById('selectedFileMeta').textContent = 'PDF · ' + (file.size / 1048576).toFixed(2) + ' MB';
            preview.hidden = false;
            remove.hidden = false;
            choose.hidden = true;
            hint.textContent = 'File siap diunggah.';
        });
        preview.addEventListener('click', function () {
            if (objectUrl) window.open(objectUrl, '_blank', 'noopener');
        });
        remove.addEventListener('click', function () {
            input.value = '';
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = null;
            selectedFile.hidden = true;
            placeholder.hidden = false;
            preview.hidden = true;
            remove.hidden = true;
            choose.hidden = false;
            hint.textContent = 'Format PDF, ukuran maksimal 5 MB.';
        });
    })();
</script>
</body>
</html>
