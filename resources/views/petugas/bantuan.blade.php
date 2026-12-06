@php
    $petugas = auth('petugas')->user();
    $namaPetugas = $petugas?->nama ?? 'Petugas';
    $inisial = collect(preg_split('/\s+/', trim($namaPetugas)))
        ->filter()
        ->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('');

    if (request()->routeIs('admin-upt.bantuan')) {
        $roleLabel = 'Admin UPT TIKP';
        $unitLabel = $petugas?->unit_kerja ?: 'UPT TIKP';
        $brandUnit = 'UPT TIKP';
        $fallbackInitial = 'TU';
        $navItems = [
            ['name' => 'admin-upt.dashboard', 'url' => route('admin-upt.dashboard'), 'label' => 'Dashboard', 'icon' => 'grid'],
            ['name' => 'admin-upt.wawancara', 'url' => route('admin-upt.wawancara'), 'label' => 'Seleksi Wawancara', 'icon' => 'users'],
            ['name' => 'admin-upt.surat-penerimaan', 'url' => route('admin-upt.surat-penerimaan'), 'label' => 'Hasil & Surat', 'icon' => 'doc'],
            ['name' => 'admin-upt.sertifikat', 'url' => route('admin-upt.sertifikat'), 'label' => 'Penerbitan Sertifikat', 'icon' => 'badge'],
            ['name' => 'admin-upt.riwayat', 'url' => route('admin-upt.riwayat'), 'label' => 'Riwayat', 'icon' => 'history'],
        ];
    } elseif (request()->routeIs('admin-pusat.bantuan')) {
        $roleLabel = 'Admin Pusat';
        $unitLabel = 'Sekretariat';
        $brandUnit = 'Dinas Pusat';
        $fallbackInitial = 'AP';
        $navItems = [
            ['name' => 'admin-pusat.dashboard', 'url' => route('admin-pusat.dashboard'), 'label' => 'Dashboard', 'icon' => 'grid'],
            ['name' => 'admin-pusat.verifikasi-berkas', 'url' => route('admin-pusat.verifikasi-berkas'), 'label' => 'Verifikasi Berkas', 'icon' => 'verify'],
            ['name' => 'admin-pusat.riwayat', 'url' => route('admin-pusat.riwayat'), 'label' => 'Riwayat', 'icon' => 'history'],
        ];
    } elseif (request()->routeIs('kepala-upt.bantuan')) {
        $roleLabel = 'Kepala UPT TIKP';
        $unitLabel = 'Pimpinan';
        $brandUnit = 'Pimpinan UPT';
        $fallbackInitial = 'KU';
        $navItems = [
            ['name' => 'kepala-upt.dashboard', 'url' => route('kepala-upt.dashboard'), 'label' => 'Dashboard', 'icon' => 'grid'],
            ['name' => 'kepala-upt.monitoring', 'url' => route('kepala-upt.monitoring'), 'label' => 'Monitoring Seleksi', 'icon' => 'tasks'],
            ['name' => 'kepala-upt.keputusan-surat', 'url' => route('kepala-upt.keputusan-surat'), 'label' => 'Keputusan & Surat', 'icon' => 'doc'],
        ];
    } else {
        $roleLabel = 'Kepala Dinas';
        $unitLabel = 'Pimpinan';
        $brandUnit = 'Pimpinan Dinas';
        $fallbackInitial = 'KD';
        $navItems = [
            ['name' => 'kepala-dinas.dashboard', 'url' => route('kepala-dinas.dashboard'), 'label' => 'Dashboard', 'icon' => 'grid'],
            ['name' => 'kepala-dinas.monitoring', 'url' => route('kepala-dinas.monitoring'), 'label' => 'Monitoring Seleksi', 'icon' => 'tasks'],
            ['name' => 'kepala-dinas.keputusan-surat', 'url' => route('kepala-dinas.keputusan-surat'), 'label' => 'Keputusan & Surat', 'icon' => 'doc'],
            ['name' => 'kepala-dinas.riwayat-peserta-lolos', 'url' => route('kepala-dinas.riwayat-peserta-lolos'), 'label' => 'Riwayat Peserta Lolos', 'icon' => 'history'],
        ];
    }

    $icons = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="10" cy="7" r="4"></circle><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path>',
        'doc' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"></path><path d="M14 3v5h5M9 13h6M9 17h6"></path>',
        'badge' => '<circle cx="12" cy="9" r="5"></circle><path d="m8.5 14-1.5 7 5-3 5 3-1.5-7"></path>',
        'history' => '<path d="M3 12a9 9 0 1 0 2.64-6.36L3 8"></path><path d="M3 3v5h5M12 7v5l3 2"></path>',
        'verify' => '<path d="M9 12l2 2 4-4"></path><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"></path>',
        'tasks' => '<path d="M9 6h11M9 12h11M9 18h11"></path><path d="m3 6 1 1 2-2M3 12l1 1 2-2M3 18l1 1 2-2"></path>',
        'help' => '<circle cx="12" cy="12" r="9"></circle><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 1-1 1.7"></path><circle cx="12" cy="17" r=".5"></circle>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><path d="m16 17 5-5-5-5M21 12H9"></path>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"></path>',
    ];
    $svg = fn ($name) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($icons[$name] ?? '').'</svg>';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0a56d6">
    <title>Bantuan {{ $roleLabel }} - PEMADIK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        :root {
            --blue: #0b3d9e;
            --blue2: #0a56d6;
            --text: #20212b;
            --muted: #606477;
            --border: #d9dce8;
            --bg: #f7f6ff;
            --sidebar-w: 260px;
        }
        html { -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: Inter, Arial, Helvetica, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        body.menu-open { overflow: hidden; }
        .app {
            display: grid;
            grid-template-columns: var(--sidebar-w) minmax(0, 1fr);
            min-height: 100vh;
        }
        .sidebar {
            position: sticky;
            top: 0;
            display: flex;
            height: 100vh;
            flex-direction: column;
            padding: 24px 14px 32px;
            overflow: hidden;
            background: linear-gradient(180deg, #0a5be0 0%, #0050cf 100%);
            color: white;
        }
        .sidebar::before, .sidebar::after {
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,.07);
            content: "";
            pointer-events: none;
        }
        .sidebar::before { top: 90px; right: -80px; width: 210px; height: 210px; }
        .sidebar::after { bottom: -70px; left: -70px; width: 330px; height: 330px; }
        .sidebar > * { position: relative; z-index: 1; }
        .brand { display: flex; align-items: center; gap: 10px; padding: 0 4px; margin-bottom: 30px; }
        .brand-logo { width: 52px; height: 70px; flex-shrink: 0; object-fit: contain; }
        .brand-title { font-size: 13px; font-weight: 700; line-height: 1.2; }
        .brand-sub { margin-top: 4px; color: rgba(255,255,255,.82); font-size: 10px; line-height: 1.4; }
        .nav, .nav-bottom { display: flex; flex-direction: column; gap: 8px; }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border: 0;
            border-radius: 10px;
            background: none;
            color: white;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.25;
            text-align: left;
            text-decoration: none;
            cursor: pointer;
        }
        .nav-link svg { width: 18px; height: 18px; flex-shrink: 0; }
        .nav-link:hover { background: rgba(255,255,255,.12); }
        .nav-link:focus-visible { outline: 2px solid white; outline-offset: 2px; }
        .nav-link.active { background: white; color: var(--blue2); font-weight: 700; }
        .nav-bottom { margin-top: auto; }
        .nav-bottom form { margin: 0; }
        .nav-bottom .nav-link { width: 100%; }
        .main { display: flex; min-width: 0; min-height: 100vh; flex-direction: column; }
        .topbar {
            position: relative;
            z-index: 5;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-height: 66px;
            padding: 12px 28px;
            border-bottom: 2px solid var(--blue2);
            background: linear-gradient(90deg, #fff 0%, #fff 55%, #eaf1ff 100%);
            box-shadow: 0 2px 4px rgba(25,35,70,.05);
        }
        .topbar-left, .topbar-right, .user { display: flex; align-items: center; }
        .topbar-left { gap: 12px; min-width: 0; }
        .menu-btn {
            display: none;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            flex-shrink: 0;
            padding: 0;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: white;
            color: var(--blue2);
            cursor: pointer;
        }
        .menu-btn svg { width: 20px; height: 20px; }
        .topbar-title { margin: 0; font-size: 16px; font-weight: 700; line-height: 1.25; }
        .topbar-sub { margin: 3px 0 0; color: var(--muted); font-size: 9px; font-weight: 600; letter-spacing: 1px; }
        .topbar-right { flex-shrink: 0; }
        .user { gap: 10px; }
        .user-info { text-align: right; line-height: 1.4; }
        .user-name { max-width: 240px; overflow: hidden; font-size: 12px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
        .user-role { color: var(--muted); font-size: 11px; font-weight: 500; }
        .avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--blue2);
            color: white;
            font-size: 12px;
            font-weight: 700;
        }
        .content {
            display: flex;
            flex: 1;
            width: 100%;
            max-width: 1320px;
            flex-direction: column;
            gap: 18px;
            margin: 0 auto;
            padding: 28px 28px 36px;
        }
        .page-heading h1 { margin: 0; font-size: 26px; font-weight: 800; }
        .page-heading p { margin: 6px 0 0; color: var(--muted); font-size: 14px; line-height: 1.5; }
        .help-panel {
            display: flex;
            flex: 1;
            min-height: 0;
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 14px;
            background: white;
            box-shadow: 0 2px 6px rgba(25,35,70,.08);
        }
        .pdf-viewer {
            display: block;
            width: 100%;
            height: clamp(420px, calc(100vh - 200px), 1000px);
            border: 0;
            border-radius: 8px;
            background: #f1f3f8;
        }
        .scrim { display: none; }
        @media (max-width: 1100px) {
            :root { --sidebar-w: 232px; }
            .content { padding: 24px 20px 32px; }
        }
        @media (max-width: 900px) {
            .app { grid-template-columns: minmax(0, 1fr); }
            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                z-index: 100;
                width: min(290px, 85vw);
                height: 100vh;
                height: 100dvh;
                overflow-x: hidden;
                overflow-y: auto;
                transform: translateX(-100%);
                visibility: hidden;
                transition: transform .25s ease, visibility 0s linear .25s;
            }
            body.menu-open .sidebar {
                transform: none;
                visibility: visible;
                box-shadow: 0 0 40px rgba(0,0,0,.3);
                transition-delay: 0s;
            }
            .scrim {
                position: fixed;
                inset: 0;
                z-index: 90;
                display: block;
                background: rgba(15,23,42,.5);
                opacity: 0;
                visibility: hidden;
                transition: opacity .25s ease, visibility 0s linear .25s;
            }
            body.menu-open .scrim { opacity: 1; visibility: visible; transition-delay: 0s; }
            .menu-btn { display: inline-flex; }
            .topbar { position: sticky; top: 0; z-index: 50; min-height: 60px; padding: 10px 16px; }
            .topbar-title { font-size: 14px; }
            .content { padding: 18px 16px 28px; }
            .pdf-viewer { height: max(65vh, 420px); }
        }
        @media (max-width: 640px) {
            .user-info { display: none; }
            .content { gap: 14px; padding: 16px 12px 24px; }
            .page-heading h1 { font-size: 23px; }
            .page-heading p { font-size: 13px; }
            .help-panel { padding: 6px; }
            .pdf-viewer { height: max(62vh, 380px); }
        }
        @media (prefers-reduced-motion: reduce) { .sidebar, .scrim { transition: none; } }
    </style>
</head>
<body>
<div class="app">
    <aside class="sidebar" id="sidebar" aria-label="Sidebar navigasi">
        <div class="brand">
            <img class="brand-logo"
                 src="{{ asset('images/logo.png') }}"
                 alt="Logo Dinas Pendidikan Jawa Timur"
                 onerror="this.style.display='none'">
            <div>
                <div class="brand-title">Dindik Jatim</div>
                <div class="brand-sub">{{ $brandUnit }}</div>
            </div>
        </div>

        <nav class="nav" aria-label="Menu utama">
            @foreach ($navItems as $item)
                <a href="{{ $item['url'] }}" class="nav-link">{!! $svg($item['icon']) !!} {{ $item['label'] }}</a>
            @endforeach
        </nav>

        <div class="nav-bottom">
            <a href="{{ url()->current() }}" class="nav-link active" aria-current="page">{!! $svg('help') !!} Bantuan</a>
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
                <button type="button" class="menu-btn" id="menu-btn"
                        aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false">
                    {!! $svg('menu') !!}
                </button>
                <div>
                    <h2 class="topbar-title">Portal Magang Dinas Pendidikan</h2>
                    <p class="topbar-sub">PROVINSI JAWA TIMUR</p>
                </div>
            </div>
            <div class="topbar-right">
                <div class="user">
                    <div class="user-info">
                        <div class="user-name">{{ $namaPetugas }}</div>
                        <div class="user-role">{{ $unitLabel }}</div>
                    </div>
                    <div class="avatar">{{ $inisial ?: $fallbackInitial }}</div>
                </div>
            </div>
        </header>

        <main class="content">
            <div class="page-heading">
                <h1>Bantuan</h1>
                <p>Panduan penggunaan PEMADIK untuk {{ $roleLabel }}.</p>
            </div>
            <section class="help-panel" aria-label="Panduan Admin dan Pimpinan PEMADIK">
                <iframe
                    class="pdf-viewer"
                    src="{{ asset('documents/Bantuan_PEMADIK_Admin.pdf') }}#toolbar=1&navpanes=0"
                    title="Panduan Admin dan Pimpinan PEMADIK"
                    loading="eager">
                </iframe>
            </section>
        </main>
    </div>
</div>
<script>
    (function () {
        var body = document.body;
        var button = document.getElementById('menu-btn');
        var scrim = document.getElementById('scrim');
        var sidebar = document.getElementById('sidebar');

        if (!button || !scrim || !sidebar) return;

        function setOpen(open) {
            body.classList.toggle('menu-open', open);
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
            button.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        }

        button.addEventListener('click', function () {
            setOpen(!body.classList.contains('menu-open'));
        });
        scrim.addEventListener('click', function () { setOpen(false); });
        sidebar.addEventListener('click', function (event) {
            if (event.target.closest('a[href]')) setOpen(false);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && body.classList.contains('menu-open')) {
                setOpen(false);
                button.focus();
            }
        });
    })();
</script>
</body>
</html>
