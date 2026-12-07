@php
    $peserta = $pengajuan->peserta;
    $periode = $pengajuan->periode;
    $surat = $pengajuan->suratPenerimaan;
    $laporan = $pengajuan->laporanAkhir;
    $sertifikat = $pengajuan->sertifikatMagang;
    $prioritasDokumen = [
        'CV' => 0,
        'Surat Pengantar' => 1,
        'Proposal' => 2,
        'Transkrip Nilai / Rapor' => 3,
    ];
    $dokumenPeserta = $pengajuan->dokumen->sortBy(
        fn ($dokumen) => $prioritasDokumen[$dokumen->jenis_dokumen] ?? count($prioritasDokumen)
    );
    $namaPeserta = $peserta->nama ?? 'Nama peserta tidak tersedia';
    $fotoUrl = $peserta?->foto_profil_url;
    $inisialPeserta = collect(preg_split('/\s+/', trim($namaPeserta)))
        ->filter()
        ->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('');
    $inisialAdmin = collect(preg_split('/\s+/', trim($admin->nama ?? 'Admin UPT')))
        ->filter()
        ->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('');
    $formatTanggal = fn ($tanggal) => $tanggal
        ? \Illuminate\Support\Carbon::parse($tanggal)->locale('id')->translatedFormat('j F Y')
        : '-';
    $statusSeleksi = $pengajuan->hasilSeleksi?->status
        ?? ($pengajuan->hasilSeleksi?->keputusan_pimpinan === 'Ditolak' ? 'Ditolak' : 'Diterima');
    $labelStatus = $statusSeleksi === 'Diterima' ? 'Diterima magang' : 'Tidak diterima';
    $tanggalMulai = $pengajuan->tanggal_mulai ?? $periode?->tanggal_mulai;
    $tanggalSelesai = $pengajuan->tanggal_selesai ?? $periode?->tanggal_selesai;
    $durasiBulan = $tanggalMulai && $tanggalSelesai
        ? max(1, (int) round(\Illuminate\Support\Carbon::parse($tanggalMulai)->floatDiffInMonths($tanggalSelesai)))
        : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0a56d6">
    <title>Profil Peserta | Admin UPT TIKP</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        :root {
            --blue: #0b3d9e;
            --blue2: #0a56d6;
            --blue-hover: #0847b5;
            --text: #20212b;
            --muted: #606477;
            --soft: #8992a5;
            --border: #d9dce8;
            --bg: #f7f6ff;
            --green: #15803d;
            --red: #dc2626;
            --sidebar-w: clamp(144px, 18vw, 260px);
        }

        html {
            -webkit-text-size-adjust: 100%;
            overflow-x: clip;
        }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', Arial, Helvetica, sans-serif;
            -webkit-font-smoothing: antialiased;
            overflow-x: clip;
        }

        body.menu-open {
            overflow: hidden;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        button {
            font: inherit;
        }

        .app {
            display: grid;
            grid-template-columns: var(--sidebar-w) minmax(0, 1fr);
            min-height: 100vh;
        }

        .sidebar {
            position: sticky;
            top: 0;
            display: flex;
            flex-direction: column;
            height: 100vh;
            padding: 24px 14px 32px;
            overflow: hidden;
            background: linear-gradient(180deg, #0a5be0 0%, #0050cf 100%);
            color: white;
        }

        .sidebar::before,
        .sidebar::after {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.07);
            content: "";
            pointer-events: none;
        }

        .sidebar::before {
            top: 90px;
            right: -80px;
            width: 210px;
            height: 210px;
        }

        .sidebar::after {
            bottom: -70px;
            left: -70px;
            width: 330px;
            height: 330px;
        }

        .sidebar > * {
            position: relative;
            z-index: 1;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0 6px;
            margin-bottom: 26px;
        }

        .brand-logo {
            width: 52px;
            height: 76px;
            flex-shrink: 0;
            object-fit: contain;
        }

        .brand-title {
            font-size: 13px;
            font-weight: 700;
            line-height: 1.2;
        }

        .brand-sub {
            margin-top: 3px;
            color: rgba(255, 255, 255, 0.82);
            font-size: 10px;
            line-height: 1.4;
        }

        .nav {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border: 0;
            border-radius: 10px;
            background: none;
            color: white;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.2;
            text-align: left;
            cursor: pointer;
        }

        .nav-link svg {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.12);
        }

        .nav-link.active {
            background: white;
            color: var(--blue2);
            font-weight: 700;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
        }

        .nav-bottom {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-top: auto;
        }

        .nav-bottom form {
            margin: 0;
        }

        .main {
            min-width: 0;
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 74px;
            padding: 12px 28px;
            border-bottom: 1px solid var(--border);
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
        }

        .topbar-left,
        .topbar-right,
        .user {
            display: flex;
            align-items: center;
        }

        .topbar-left {
            gap: 12px;
        }

        .topbar-title {
            margin: 0;
            color: var(--text);
            font-size: 14px;
            font-weight: 700;
        }

        .topbar-sub {
            margin: 3px 0 0;
            color: var(--soft);
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.8px;
        }

        .topbar-right {
            gap: 16px;
        }

        .user {
            gap: 10px;
        }

        .user-info {
            text-align: right;
        }

        .user-name {
            color: var(--text);
            font-size: 11px;
            font-weight: 700;
        }

        .user-role {
            margin-top: 3px;
            color: var(--soft);
            font-size: 9px;
        }

        .avatar,
        .person-avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            overflow: hidden;
            border-radius: 50%;
            background: #eaf1ff;
            color: var(--blue2);
            font-weight: 800;
        }

        .avatar {
            width: 36px;
            height: 36px;
            font-size: 11px;
        }

        .menu-btn {
            display: none;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border: 1px solid var(--border);
            border-radius: 9px;
            background: white;
            color: var(--blue);
            cursor: pointer;
        }

        .menu-btn svg {
            width: 18px;
            height: 18px;
        }

        .content {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            padding: 24px 28px 36px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-wrap: nowrap;
            margin-bottom: 20px;
            color: var(--blue2);
            font-size: 14px;
            font-weight: 700;
            line-height: 1.4;
            white-space: nowrap;
        }

        .back-link svg {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
        }

        .back-link:hover {
            color: var(--blue-hover);
            text-decoration: underline;
        }

        .page-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 18px;
        }

        .eyebrow {
            margin: 0 0 7px;
            color: var(--blue2);
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }

        .page-heading h1 {
            margin: 0;
            color: var(--text);
            font-size: 26px;
            font-weight: 700;
            line-height: 1.25;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 11px;
            border: 1px solid #bbf7d0;
            border-radius: 999px;
            background: #f0fdf4;
            color: var(--green);
            font-size: 13px;
            font-weight: 600;
            line-height: 1.3;
            white-space: nowrap;
        }

        .status-pill.rejected {
            border-color: #fecaca;
            background: #fef2f2;
            color: var(--red);
        }

        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
        }

        .profile-banner {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 18px;
            padding: 18px 20px;
            border: 1px solid #dbe6fa;
            border-radius: 14px;
            background: linear-gradient(120deg, #f8fbff 0%, #fff 75%);
        }

        .person-avatar {
            width: 56px;
            height: 56px;
            font-size: 16px;
        }

        .person-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .person-avatar-fallback {
            display: none;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
        }

        .profile-banner h2 {
            margin: 0;
            color: var(--text);
            font-size: 18px;
            font-weight: 700;
            line-height: 1.3;
        }

        .profile-banner p {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: 11px;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            align-items: start;
        }

        .panel {
            min-width: 0;
            padding: 20px;
            border: 1px solid var(--border);
            border-radius: 14px;
            background: white;
            box-shadow: 0 2px 6px rgba(25, 35, 70, 0.05);
        }

        .panel.full {
            grid-column: 1 / -1;
        }

        .panel-heading {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 16px;
        }

        .panel-heading svg {
            width: 17px;
            height: 17px;
            color: var(--blue2);
            flex-shrink: 0;
        }

        .panel-heading h2 {
            margin: 0;
            color: var(--text);
            font-size: 13px;
            font-weight: 800;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px 20px;
        }

        .info-item {
            min-width: 0;
        }

        .info-item.full {
            grid-column: 1 / -1;
        }

        .info-label {
            margin-bottom: 5px;
            color: var(--soft);
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.35px;
            text-transform: uppercase;
        }

        .info-value {
            color: var(--text);
            font-size: 11px;
            font-weight: 600;
            line-height: 1.55;
            overflow-wrap: anywhere;
        }

        .doc-list {
            display: grid;
            gap: 10px;
        }

        .doc-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 12px 13px;
            border: 1px solid #edf0f5;
            border-radius: 10px;
            background: #fbfcff;
        }

        .doc-copy {
            min-width: 0;
        }

        .doc-title {
            color: var(--text);
            font-size: 11px;
            font-weight: 700;
        }

        .doc-meta {
            margin-top: 4px;
            color: var(--soft);
            font-size: 9px;
            overflow-wrap: anywhere;
        }

        .doc-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 30px;
            padding: 0 11px;
            border: 1px solid #d7e4ff;
            border-radius: 7px;
            background: #f1f5fb;
            color: var(--blue2);
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .doc-link:hover {
            background: #e3ecfb;
        }

        .empty-note {
            padding: 16px;
            border: 1px dashed var(--border);
            border-radius: 10px;
            color: var(--soft);
            font-size: 10px;
            text-align: center;
        }

        .status-text {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--muted);
            font-size: 10px;
            font-weight: 600;
        }

        .status-text.ready {
            color: var(--green);
        }

        .page-description {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.5;
        }

        .profile-layout {
            display: grid;
            grid-template-columns: minmax(0, 0.4fr) minmax(0, 1fr);
            gap: 14px;
            align-items: start;
        }

        .profile-column {
            display: flex;
            min-width: 0;
            flex-direction: column;
            gap: 10px;
        }

        .profile-layout .panel {
            padding: 16px;
            border-radius: 10px;
        }

        .page-footer {
            margin-top: 20px;
            color: var(--muted);
            font-size: 12px;
        }

        .profile-card {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .profile-overview {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .profile-overview > div:last-child {
            min-width: 0;
        }

        .profile-overview .person-avatar {
            width: 38px;
            height: 38px;
            font-size: 11px;
        }

        .profile-overview h2 {
            margin: 0;
            color: var(--text);
            font-size: 18px;
            font-weight: 700;
            line-height: 1.3;
        }

        .profile-overview p {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .profile-facts {
            display: grid;
            gap: 12px;
        }

        .profile-fact-label,
        .registration-label {
            margin-bottom: 4px;
            color: var(--soft);
            font-size: 13px;
            font-weight: 500;
            line-height: 1.35;
        }

        .profile-fact-value,
        .registration-value {
            color: var(--text);
            font-size: 14px;
            font-weight: 500;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .registration-description {
            margin: -7px 0 14px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.5;
        }

        .registration-section + .registration-section {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #e7ebf3;
        }

        .registration-section-title {
            margin: 0 0 9px;
            color: var(--soft);
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.45px;
            line-height: 1.35;
            text-transform: uppercase;
        }

        .registration-list {
            display: grid;
            gap: 8px;
        }

        .registration-note {
            margin-top: 10px;
            padding: 8px 9px;
            border-radius: 6px;
            background: #eaf1ff;
            color: #475569;
            font-size: 12px;
            line-height: 1.45;
        }

        .panel-title-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
        }

        .panel-title {
            display: flex;
            align-items: center;
            gap: 7px;
            min-width: 0;
            margin: 0;
            color: var(--text);
            font-size: 16px;
            font-weight: 700;
            line-height: 1.3;
        }

        .panel-title svg {
            width: 15px;
            height: 15px;
            color: var(--blue2);
            flex-shrink: 0;
        }

        .mini-badge {
            padding: 4px 7px;
            border-radius: 999px;
            background: #e8f8ef;
            color: var(--green);
            font-size: 13px;
            font-weight: 600;
            line-height: 1.3;
            white-space: nowrap;
        }

        .mini-badge.orange {
            background: #fff4e5;
            color: #c2410c;
        }

        .mini-badge.neutral {
            background: #f1f3f7;
            color: var(--muted);
        }

        .period-dates {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            padding: 12px 13px;
            border-radius: 8px;
            background: #f4f6f9;
        }

        .period-date-label {
            margin-bottom: 4px;
            color: var(--soft);
            font-size: 13px;
        }

        .period-date-value {
            color: var(--text);
            font-size: 14px;
            font-weight: 600;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .period-note {
            margin: 9px 0 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.5;
        }

        .documents-description {
            margin: -5px 0 9px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.45;
        }

        .participant-documents {
            display: grid;
        }

        .participant-document {
            display: grid;
            grid-template-columns: 22px minmax(0, 1fr) auto;
            align-items: center;
            gap: 8px;
            min-height: 38px;
            border-bottom: 1px solid #e7ebf3;
        }

        .participant-document:last-child {
            border-bottom: 0;
        }

        .document-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            height: 22px;
            border-radius: 5px;
            background: #eef4ff;
            color: var(--blue2);
        }

        .document-icon svg {
            width: 12px;
            height: 12px;
        }

        .participant-document-name {
            color: var(--text);
            font-size: 13px;
            font-weight: 600;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .participant-document-file {
            margin-top: 3px;
            color: var(--soft);
            font-size: 12px;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .document-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            min-height: 22px;
            padding: 0 8px;
            border-radius: 5px;
            background: var(--blue2);
            color: white;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.2;
            white-space: nowrap;
        }

        .document-link:hover {
            background: var(--blue-hover);
        }

        .document-link svg {
            width: 9px;
            height: 9px;
        }

        .documents-footnote {
            margin: 8px 0 0;
            color: var(--muted);
            font-size: 12px;
        }

        .official-document {
            display: grid;
            grid-template-columns: 28px minmax(0, 1fr) auto;
            align-items: center;
            gap: 9px;
            padding: 10px;
            border-radius: 7px;
            background: #edf4ff;
        }

        .official-document .document-icon {
            width: 28px;
            height: 28px;
            background: white;
        }

        .official-details {
            color: var(--text);
            font-size: 12px;
            line-height: 1.55;
        }

        .official-details strong {
            display: block;
            margin-bottom: 3px;
            font-size: 14px;
            font-weight: 600;
        }

        .report-card .panel-title-row {
            margin-bottom: 8px;
        }

        .report-status {
            margin: 0 0 8px;
            color: #c2410c;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.35;
        }

        .report-status.ready {
            color: var(--green);
        }

        .report-description,
        .certificate-description {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.5;
        }

        .certificate-heading {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 8px;
        }

        .certificate-heading svg {
            width: 11px;
            height: 11px;
            color: var(--soft);
        }

        .certificate-heading strong {
            color: var(--text);
            font-size: 14px;
            font-weight: 600;
        }

        .certificate-notice {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            padding: 7px 8px;
            border-radius: 6px;
            background: #f3f4f6;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.4;
        }

        .certificate-notice svg {
            width: 10px;
            height: 10px;
            flex-shrink: 0;
        }

        .empty-note {
            padding: 12px;
            color: var(--soft);
            font-size: 12px;
            text-align: center;
        }

        .scrim {
            display: none;
        }

        @media (max-width: 1050px) {
            .content {
                padding: 20px;
            }
        }

        @media (min-width: 701px) and (max-width: 900px) {
            .sidebar {
                padding: 14px 8px 18px;
            }

            .brand {
                gap: 5px;
                padding: 0 2px;
                margin-bottom: 13px;
            }

            .brand-logo {
                width: 28px;
                height: 40px;
            }

            .brand-title {
                font-size: 8px;
            }

            .brand-sub {
                margin-top: 1px;
                font-size: 6px;
            }

            .nav {
                gap: 4px;
            }

            .nav-link {
                gap: 5px;
                padding: 7px 8px;
                border-radius: 6px;
                font-size: 7px;
            }

            .nav-link svg {
                width: 9px;
                height: 9px;
            }

            .topbar {
                min-height: 37px;
                padding: 5px 16px;
            }

            .topbar-left {
                gap: 6px;
            }

            .topbar-title {
                font-size: 8px;
            }

            .topbar-sub {
                margin-top: 1px;
                font-size: 5px;
            }

            .topbar-right,
            .user {
                gap: 6px;
            }



            .user-name {
                font-size: 6px;
            }

            .user-role {
                margin-top: 1px;
                font-size: 5px;
            }

            .avatar {
                width: 18px;
                height: 18px;
                font-size: 6px;
            }

            .content {
                padding: 12px 16px 18px;
            }

            .back-link {
                gap: 8px;
                margin-bottom: 13px;
                font-size: 14px;
            }

            .back-link svg {
                width: 16px;
                height: 16px;
            }

            .page-heading {
                margin-bottom: 10px;
            }

            .page-heading h1 {
                font-size: 26px;
            }

            .page-description {
                margin-top: 4px;
                font-size: 13px;
            }

            .profile-layout {
                gap: 12px;
            }

            .profile-column {
                gap: 9px;
            }

            .profile-layout .panel {
                padding: 12px;
                border-radius: 8px;
                box-shadow: 0 1px 5px rgba(25, 35, 70, 0.05);
            }

            .profile-card {
                gap: 9px;
            }

            .profile-overview {
                gap: 8px;
            }

            .profile-overview .person-avatar {
                width: 28px;
                height: 28px;
                font-size: 12px;
            }

            .profile-overview h2 {
                font-size: 18px;
            }

            .profile-overview p {
                margin-top: 2px;
                font-size: 14px;
            }

            .profile-facts {
                gap: 9px;
            }

            .profile-fact-label,
            .registration-label {
                margin-bottom: 3px;
                font-size: 13px;
            }

            .profile-fact-value,
            .registration-value {
                font-size: 14px;
            }

            .status-pill {
                align-self: flex-start;
                padding: 3px 6px;
                font-size: 13px;
            }

            .panel-title-row {
                margin-bottom: 8px;
            }

            .panel-title {
                gap: 5px;
                font-size: 16px;
            }

            .panel-title svg {
                width: 11px;
                height: 11px;
            }

            .mini-badge {
                padding: 3px 5px;
                font-size: 13px;
            }

            .period-dates {
                gap: 8px;
                padding: 9px 10px;
            }

            .period-date-label {
                font-size: 13px;
            }

            .period-date-value {
                font-size: 14px;
            }

            .period-note {
                margin-top: 7px;
                font-size: 12px;
            }

            .documents-description {
                margin: -3px 0 6px;
                font-size: 12px;
            }

            .participant-document {
                grid-template-columns: 20px minmax(0, 1fr) auto;
                gap: 7px;
                min-height: 36px;
            }

            .document-icon {
                width: 20px;
                height: 20px;
            }

            .participant-document-name {
                font-size: 13px;
            }

            .participant-document-file {
                margin-top: 2px;
                font-size: 12px;
            }

            .document-link {
                min-height: 21px;
                padding: 0 7px;
                font-size: 13px;
            }

            .documents-footnote {
                margin-top: 6px;
                font-size: 12px;
            }

            .official-document {
                grid-template-columns: 24px minmax(0, 1fr) auto;
                gap: 7px;
                padding: 8px;
            }

            .official-document .document-icon {
                width: 24px;
                height: 24px;
            }

            .official-details {
                font-size: 12px;
            }

            .official-details strong {
                font-size: 14px;
            }

            .report-status {
                font-size: 13px;
            }

            .report-description,
            .certificate-description,
            .certificate-notice {
                font-size: 12px;
            }

            .certificate-heading strong {
                font-size: 14px;
            }
        }

        @media (max-width: 700px) {
            .app {
                grid-template-columns: minmax(0, 1fr);
            }

            .profile-layout {
                grid-template-columns: 1fr;
            }

            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                z-index: 100;
                width: min(290px, 85vw);
                height: 100vh;
                height: 100dvh;
                transform: translateX(-100%);
                visibility: hidden;
                transition: transform 0.25s ease, visibility 0s linear 0.25s;
            }

            body.menu-open .sidebar {
                transform: none;
                visibility: visible;
                box-shadow: 0 0 40px rgba(15, 23, 42, 0.24);
                transition-delay: 0s;
            }

            .scrim {
                position: fixed;
                inset: 0;
                z-index: 90;
                display: block;
                background: rgba(15, 23, 42, 0.5);
                opacity: 0;
                visibility: hidden;
                transition: opacity 0.25s ease, visibility 0s linear 0.25s;
            }

            body.menu-open .scrim {
                opacity: 1;
                visibility: visible;
                transition-delay: 0s;
            }

            .menu-btn {
                display: inline-flex;
            }

            .topbar {
                position: sticky;
                min-height: 60px;
                padding: 10px 16px;
            }

            .content {
                padding: 16px;
            }
        }

        @media (max-width: 640px) {
            .user-info {
                display: none;
            }

            .page-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .profile-layout {
                grid-template-columns: 1fr;
            }

            .profile-layout .panel {
                padding: 16px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .sidebar,
            .scrim {
                transition: none;
            }
        }


        /* Penyesuaian tipografi halaman Profil Peserta */
        @media (min-width: 901px) {
            /* Judul halaman */
            .page-heading h1 {
                font-size: 24px;
                line-height: 1.3;
            }

            .page-description {
                font-size: 13px;
            }

            /* Kartu identitas peserta */
            .profile-overview h2 {
                font-size: 17px;
                line-height: 1.35;
            }

            .profile-overview p {
                font-size: 11px;
                line-height: 1.4;
            }

            .status-pill {
                font-size: 11px;
                padding: 5px 9px;
            }

            .profile-fact-label,
            .registration-label {
                font-size: 11px;
                line-height: 1.4;
            }

            .profile-fact-value,
            .registration-value {
                font-size: 12px;
                line-height: 1.5;
            }

            /* Judul dan isi panel */
            .panel-title {
                font-size: 15px;
                line-height: 1.35;
            }

            .registration-description,
            .period-note,
            .documents-description,
            .documents-footnote,
            .report-description,
            .certificate-description {
                font-size: 11px;
                line-height: 1.5;
            }

            .registration-section-title {
                font-size: 11px;
                margin-bottom: 8px;
            }

            .registration-note {
                font-size: 10px;
            }

            /* Periode magang */
            .mini-badge {
                font-size: 10px;
            }

            .period-date-label {
                font-size: 11px;
            }

            .period-date-value {
                font-size: 13px;
            }

            /* Dokumen peserta */
            .participant-document-name {
                font-size: 12px;
            }

            .participant-document-file {
                font-size: 10px;
            }

            .document-link {
                font-size: 11px;
                min-height: 28px;
                padding: 0 9px;
            }

            /* Dokumen resmi dan sertifikat */
            .official-details {
                font-size: 11px;
            }

            .official-details strong {
                font-size: 12px;
            }

            .report-status,
            .certificate-heading strong {
                font-size: 12px;
            }

            .certificate-notice {
                font-size: 10px;
            }

            .page-footer {
                font-size: 10px;
            }
        }

        /* Tipografi dan tata letak Profil Peserta (patch override) */

    :root {
        /* abu-abu lebih gelap supaya label terbaca (kontras sebelumnya ~3:1) */
        --soft: #6b7385;
    }

    /* ---------- Judul halaman ---------- */
    .page-heading h1 {
        font-size: 24px;
        font-weight: 700;
        line-height: 1.3;
    }

    .page-description {
        font-size: 14px;
        line-height: 1.5;
    }

    /* ---------- Layout 2 kolom (5 : 7) ---------- */
    .profile-layout {
        grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
        gap: 16px;
    }

    .profile-column {
        gap: 16px;
    }

    .profile-layout .panel {
        padding: 18px 20px;
        border-radius: 12px;
    }

    /* ---------- Judul card: seragam, tidak patah ---------- */
    .panel-title-row {
        flex-wrap: wrap;
        gap: 8px 12px;
        margin-bottom: 12px;
    }

    .panel-title {
        font-size: 16px;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
    }

    .panel-title svg {
        width: 18px;
        height: 18px;
    }

    .mini-badge,
    .status-pill {
        font-size: 12px;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
    }

    .mini-badge {
        padding: 3px 10px;
    }

    .status-pill {
        align-self: flex-start;
        padding: 4px 12px;
    }

    /* ---------- Kartu identitas ---------- */
    .profile-overview {
        gap: 12px;
    }

    .profile-overview .person-avatar {
        width: 44px;
        height: 44px;
        font-size: 14px;
    }

    .profile-overview h2 {
        font-size: 17px;
        font-weight: 600;
        line-height: 1.35;
        text-transform: capitalize; /* "tanaya maritza" -> "Tanaya Maritza" */
    }

    .profile-overview p {
        margin-top: 2px;
        font-size: 13px;
        line-height: 1.4;
    }

    .profile-facts {
        gap: 14px;
    }

    /* ---------- Label kecil abu-abu, nilai medium ---------- */
    .profile-fact-label,
    .registration-label,
    .period-date-label {
        margin-bottom: 2px;
        font-size: 12px;
        font-weight: 400;
        line-height: 1.4;
        color: var(--soft);
    }

    .profile-fact-value,
    .registration-value,
    .period-date-value {
        font-size: 14px;
        font-weight: 500;
        line-height: 1.5;
        color: var(--text);
        font-variant-numeric: tabular-nums; /* angka NIK & WA sejajar */
    }

    /* "JAWA TIMUR" / "KABUPATEN LAMONGAN" -> "Jawa Timur" / "Kabupaten Lamongan"
    (hanya tampilan, data di database tidak berubah) */
    .registration-value {
        text-transform: capitalize;
    }

    /* ---------- Data registrasi ---------- */
    .registration-description {
        margin: -6px 0 14px;
        font-size: 13px;
        line-height: 1.5;
    }

    .registration-section + .registration-section {
        margin-top: 14px;
        padding-top: 14px;
    }

    .registration-section-title {
        margin-bottom: 10px;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.06em;
    }

    .registration-list {
        gap: 12px;
    }

    /* Alamat domisili jadi 2 kolom supaya card lebih pendek */
    .registration-section + .registration-section .registration-list {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px 16px;
    }

    .registration-note {
        font-size: 12px;
    }

    /* ---------- Periode magang ---------- */
    .period-dates {
        gap: 16px;
        padding: 12px 16px;
    }

    .period-note {
        margin-top: 10px;
        font-size: 13px;
        line-height: 1.5;
    }

    /* ---------- Daftar dokumen: lebih lega ---------- */
    .documents-description {
        margin: -4px 0 8px;
        font-size: 13px;
        line-height: 1.5;
    }

    .participant-document {
        grid-template-columns: 32px minmax(0, 1fr) auto;
        gap: 12px;
        min-height: 56px;
        padding: 10px 0;
    }

    .document-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
    }

    .document-icon svg {
        width: 16px;
        height: 16px;
    }

    .participant-document-name {
        font-size: 14px;
        font-weight: 500;
        line-height: 1.35;
    }

    .participant-document-file {
        margin-top: 2px;
        font-size: 12px;
    }

    .document-link {
        gap: 6px;
        min-height: 32px;
        padding: 0 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
    }

    .document-link svg {
        width: 14px;
        height: 14px;
    }

    .documents-footnote {
        margin-top: 10px;
        font-size: 12px;
    }

    /* ---------- Dokumen resmi ---------- */
    .official-document {
        grid-template-columns: 32px minmax(0, 1fr) auto;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 10px;
    }

    .official-document .document-icon {
        width: 32px;
        height: 32px;
    }

    .official-details {
        font-size: 13px;
        line-height: 1.55;
        color: var(--muted);
    }

    .official-details strong {
        margin-bottom: 2px;
        font-size: 14px;
        font-weight: 600;
        color: var(--text);
    }

    /* ---------- Laporan akhir & sertifikat ---------- */
    .report-status {
        font-size: 14px;
        font-weight: 600;
    }

    .report-description,
    .certificate-description {
        font-size: 13px;
        line-height: 1.55;
    }

    .certificate-heading {
        gap: 8px;
        margin-bottom: 6px;
    }

    .certificate-heading svg {
        width: 16px;
        height: 16px;
    }

    .certificate-heading strong {
        font-size: 14px;
        font-weight: 600;
    }

    .certificate-notice {
        gap: 8px;
        margin-top: 12px;
        padding: 8px 12px;
        border-radius: 8px;
        font-size: 12px;
    }

    .certificate-notice svg {
        width: 14px;
        height: 14px;
    }

    .empty-note {
        font-size: 13px;
    }

    .page-footer {
        margin-top: 20px;
        font-size: 12px;
    }

    /* ---------- Mobile: kolom tunggal, tombol tidak menyempit ---------- */
    @media (max-width: 700px) {
        .profile-layout {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 480px) {
        .participant-document,
        .official-document {
            grid-template-columns: 32px minmax(0, 1fr);
        }

        .participant-document .document-link,
        .participant-document .mini-badge,
        .official-document .document-link {
            grid-column: 2;
            justify-self: start;
        }
    }

    .panel-title { font-size: 15px; }
    .profile-overview h2 { font-size: 16px; }
    .profile-fact-value,
    .registration-value,
    .period-date-value,
    .participant-document-name { font-size: 13px; }

    .nav-bottom .nav-link { 
        width: 100%;
    }
    </style>
</head>
<body>
@php
    $icons = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20v-1a6.5 6.5 0 0 1 13 0v1M16 5.5a3 3 0 0 1 0 5.5M18.5 20v-1a5 5 0 0 0-3-4.6"/>',
        'doc' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'badge' => '<circle cx="12" cy="9" r="5"/><path d="m8.5 13.5-1.5 7.5 5-3 5 3-1.5-7.5"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
        'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 1-1 1.7"/><circle cx="12" cy="17" r=".5"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'back' => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'person' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
    ];
    $svg = fn (string $name) =>
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($icons[$name] ?? '') . '</svg>';
@endphp

<div class="app">
    <aside class="sidebar" id="sidebar" aria-label="Sidebar navigasi">
        <div class="brand">
            <img class="brand-logo"
                 src="{{ asset('images/logo.png') }}"
                 alt="Logo Dinas Pendidikan Jawa Timur"
                 onerror="this.style.display='none'">
            <div>
                <div class="brand-title">Dindik Jatim</div>
                <div class="brand-sub">UPT TIKP</div>
            </div>
        </div>

        <nav class="nav" aria-label="Menu utama">
            <a href="{{ route('admin-upt.dashboard') }}" class="nav-link">
                {!! $svg('grid') !!} Dashboard
            </a>
            <a href="{{ route('admin-upt.wawancara') }}" class="nav-link">
                {!! $svg('users') !!} Seleksi Wawancara
            </a>
            <a href="{{ route('admin-upt.surat-penerimaan') }}" class="nav-link">
                {!! $svg('doc') !!} Hasil &amp; Surat
            </a>
            <a href="{{ route('admin-upt.sertifikat') }}" class="nav-link">
                {!! $svg('badge') !!} Penerbitan Sertifikat
            </a>
            <a href="{{ route('admin-upt.riwayat') }}" class="nav-link active" aria-current="page">
                {!! $svg('history') !!} Riwayat
            </a>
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
                        <div class="user-name">{{ $admin->nama ?? 'Admin UPT TIKP' }}</div>
                        <div class="user-role">{{ $admin->unit_kerja ?? 'UPT TIKP' }}</div>
                    </div>
                    <div class="avatar">{{ $inisialAdmin ?: 'AU' }}</div>
                </div>
            </div>
        </header>

        <main class="content">
            <a href="{{ route('admin-upt.riwayat', [], false) }}" class="back-link">
                {!! $svg('back') !!} Kembali ke riwayat
            </a>

            <div class="page-heading">
                <div>
                    <h1>Profil Peserta</h1>
                    <p class="page-description">
                        Data registrasi, periode magang, dan seluruh dokumen peserta dalam satu halaman.
                    </p>
                </div>
            </div>

            <div class="profile-layout">
                <div class="profile-column">
                    <section class="panel profile-card">
                        <div class="profile-overview">
                            <div class="person-avatar">
                                @if ($fotoUrl)
                                    <img src="{{ $fotoUrl }}" alt="Foto {{ $namaPeserta }}"
                                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                                    <span class="person-avatar-fallback" aria-hidden="true">{{ $inisialPeserta ?: 'P' }}</span>
                                @else
                                    {{ $inisialPeserta ?: 'P' }}
                                @endif
                            </div>
                            <div>
                                <h2>{{ $namaPeserta }}</h2>
                                <p>{{ $peserta->nama_instansi ?? 'Instansi tidak tersedia' }}</p>
                            </div>
                        </div>
                        <span class="status-pill {{ $statusSeleksi === 'Ditolak' ? 'rejected' : '' }}">
                            {{ $labelStatus }}
                        </span>
                        <div class="profile-facts">
                            <div>
                                <div class="profile-fact-label">Instansi</div>
                                <div class="profile-fact-value">{{ $peserta->nama_instansi ?? '-' }}</div>
                            </div>
                            <div>
                                <div class="profile-fact-label">Jurusan/Program Studi</div>
                                <div class="profile-fact-value">{{ $peserta->jurusan ?? '-' }}</div>
                            </div>
                        </div>
                    </section>

                    <section class="panel">
                        <div class="panel-title-row">
                            <h2 class="panel-title">Data registrasi peserta</h2>
                        </div>
                        <p class="registration-description">Informasi dari formulir pendaftaran akun.</p>

                        <div class="registration-section">
                            <h3 class="registration-section-title">Data diri</h3>
                            <div class="registration-list">
                                <div>
                                    <div class="registration-label">Nama lengkap (sesuai KTP)</div>
                                    <div class="registration-value">{{ $peserta->nama ? \Illuminate\Support\Str::title($peserta->nama) : '-' }}</div>
                                </div>
                                <div>
                                    <div class="registration-label">NIK 16 digit</div>
                                    <div class="registration-value">{{ $peserta->nik ?: 'Belum ditampilkan' }}</div>
                                </div>
                                <div>
                                    <div class="registration-label">No. WhatsApp/Telepon</div>
                                    <div class="registration-value">{{ $peserta->no_telepon ?: 'Belum ditampilkan' }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="registration-section">
                            <h3 class="registration-section-title">Alamat domisili</h3>
                            <div class="registration-list">
                                <div>
                                    <div class="registration-label">Provinsi</div>
                                    <div class="registration-value">{{ $peserta->provinsi ? \Illuminate\Support\Str::title($peserta->provinsi) : 'Belum ditampilkan' }}</div>
                                </div>
                                <div>
                                    <div class="registration-label">Kabupaten/Kota</div>
                                    <div class="registration-value">{{ $peserta->kabupaten_kota ? \Illuminate\Support\Str::title($peserta->kabupaten_kota) : 'Belum ditampilkan' }}</div>
                                </div>
                                <div>
                                    <div class="registration-label">Kecamatan</div>
                                    <div class="registration-value">{{ $peserta->kecamatan ? \Illuminate\Support\Str::title($peserta->kecamatan) : 'Belum ditampilkan' }}</div>
                                </div>
                                <div>
                                    <div class="registration-label">Kelurahan</div>
                                    <div class="registration-value">{{ $peserta->kelurahan ? \Illuminate\Support\Str::title($peserta->kelurahan) : 'Belum ditampilkan' }}</div>
                                </div>
                            </div>
                            @if (!$peserta->alamat && !$peserta->provinsi && !$peserta->kabupaten_kota && !$peserta->kecamatan && !$peserta->kelurahan)
                                <div class="registration-note">
                                    Data alamat domisili belum dilengkapi pada profil peserta.
                                </div>
                            @endif
                        </div>
                    </section>

                    <section class="panel report-card">
                        <div class="panel-title-row">
                            <h2 class="panel-title">{!! $svg('file') !!} Laporan akhir</h2>
                            <span class="mini-badge {{ $laporan ? '' : 'orange' }}">
                                {{ $laporan ? 'Sudah dikumpulkan' : 'Belum dikumpulkan' }}
                            </span>
                        </div>
                        @if ($laporan)
                            <p class="report-status ready">Laporan akhir sudah diunggah</p>
                            <p class="report-description">
                                {{ $laporan->nama_berkas ?: ($laporan->file_path ? basename($laporan->file_path) : 'File tidak tersedia') }}
                                &bull; {{ $formatTanggal($laporan->tanggal_unggah) }}
                            </p>
                            @if ($laporan->file_path)
                                <a class="document-link" target="_blank" rel="noopener"
                                   href="{{ route('admin-upt.riwayat.dokumen', ['id' => $pengajuan->id_pengajuan, 'jenis' => 'laporan-akhir', 'dokumen' => $laporan->id_laporan], false) }}">
                                    {!! $svg('eye') !!} Lihat Dokumen
                                </a>
                            @endif
                        @else
                            <p class="report-description">Peserta belum mengumpulkan laporan akhir magang.</p>
                        @endif
                    </section>
                </div>

                <div class="profile-column">
                    <section class="panel">
                        <div class="panel-title-row">
                            <h2 class="panel-title">{!! $svg('calendar') !!} Periode magang</h2>
                            <span class="mini-badge">{{ $durasiBulan ? $durasiBulan . ' bulan' : 'Durasi tidak tersedia' }}</span>
                        </div>
                        <div class="period-dates">
                            <div>
                                <div class="period-date-label">Tanggal mulai</div>
                                <div class="period-date-value">{{ $formatTanggal($tanggalMulai) }}</div>
                            </div>
                            <div>
                                <div class="period-date-label">Tanggal selesai</div>
                                <div class="period-date-value">{{ $formatTanggal($tanggalSelesai) }}</div>
                            </div>
                        </div>
                        <p class="period-note">
                            Unit penempatan: {{ $pengajuan->sub_unit_penempatan ?? $pengajuan->sub_unit_tujuan ?? 'UPT TIKP' }}
                            &bull; Dinas Pendidikan Provinsi Jawa Timur
                        </p>
                    </section>

                    <section class="panel">
                        <div class="panel-title-row">
                            <h2 class="panel-title">{!! $svg('file') !!} Dokumen unggahan peserta</h2>
                            <span class="mini-badge">{{ $dokumenPeserta->count() }} dokumen</span>
                        </div>
                        <p class="documents-description">
                            Berkas pengajuan magang dari peserta, terpisah dari dokumen resmi Dispendik.
                        </p>
                        @if ($dokumenPeserta->isNotEmpty())
                            <div class="participant-documents">
                                @foreach ($dokumenPeserta as $dokumen)
                                    <div class="participant-document">
                                        <span class="document-icon">{!! $svg('file') !!}</span>
                                        <div>
                                            <div class="participant-document-name">{{ $dokumen->jenis_dokumen }}</div>
                                            <div class="participant-document-file">
                                                {{ $dokumen->nama_berkas ?: ($dokumen->file_path ? basename($dokumen->file_path) : 'File tidak tersedia') }}
                                            </div>
                                        </div>
                                        @if ($dokumen->file_path)
                                            <a class="document-link" target="_blank" rel="noopener"
                                               href="{{ route('admin-upt.riwayat.dokumen', ['id' => $pengajuan->id_pengajuan, 'jenis' => 'dokumen', 'dokumen' => $dokumen->id_dokumen], false) }}">
                                                {!! $svg('eye') !!} Lihat Dokumen
                                            </a>
                                        @else
                                            <span class="mini-badge neutral">File tidak tersedia</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            <p class="documents-footnote">Contoh berkas sesuai persyaratan pengajuan magang.</p>
                        @else
                            <div class="empty-note">Belum ada dokumen unggahan untuk pengajuan ini.</div>
                        @endif
                    </section>

                    <section class="panel">
                        <div class="panel-title-row">
                            <h2 class="panel-title">{!! $svg('file') !!} Dokumen resmi Dispendik</h2>
                            <span class="mini-badge {{ $surat ? '' : 'neutral' }}">
                                {{ $surat ? '1 tersedia' : 'Tidak tersedia' }}
                            </span>
                        </div>
                        @if ($surat)
                            <div class="official-document">
                                <span class="document-icon">{!! $svg('file') !!}</span>
                                <div class="official-details">
                                    <strong>Surat Penerimaan Magang</strong>
                                    No. {{ $surat->nomor_surat ?? '-' }}<br>
                                    {{ $surat->pejabat_penandatangan ?? 'Dinas Pendidikan Provinsi Jawa Timur' }}<br>
                                    Diterbitkan {{ $formatTanggal($surat->tanggal_terbit) }}
                                </div>
                                @if ($surat->file_path)
                                    <a class="document-link" target="_blank" rel="noopener"
                                       href="{{ route('admin-upt.surat-penerimaan.file', $surat->id_surat, false) }}">
                                        {!! $svg('eye') !!} Lihat Dokumen
                                    </a>
                                @endif
                            </div>
                        @else
                            <div class="empty-note">Surat penerimaan tidak tersedia pada data arsip ini.</div>
                        @endif
                    </section>

                    <section class="panel">
                        <div class="panel-title-row">
                            <h2 class="panel-title">{!! $svg('lock') !!} Sertifikat magang</h2>
                            <span class="mini-badge {{ $sertifikat ? '' : 'orange' }}">
                                {{ $sertifikat ? 'Tersedia' : 'Belum tersedia' }}
                            </span>
                        </div>
                        <div class="certificate-heading">
                            {!! $svg('file') !!}
                            <strong>
                                @if ($laporan)
                                    Laporan akhir sudah dikumpulkan
                                @else
                                    Laporan akhir belum dikumpulkan
                                @endif
                            </strong>
                        </div>
                        <p class="certificate-description">
                            @if ($sertifikat)
                                Sertifikat nomor {{ $sertifikat->nomor_sertifikat ?? '-' }} diterbitkan
                                {{ $formatTanggal($sertifikat->tanggal_terbit) }}.
                            @elseif ($laporan)
                                Laporan akhir sudah tersedia. Sertifikat magang belum diterbitkan.
                            @else
                                Sertifikat belum dapat diterbitkan karena laporan akhir belum dikumpulkan.
                                Untuk dokumen resmi Dispendik, saat ini hanya surat penerimaan yang tersedia.
                            @endif
                        </p>
                        @if ($sertifikat && $sertifikat->file_path)
                            <a class="document-link" target="_blank" rel="noopener"
                               href="{{ route('admin-upt.riwayat.dokumen', ['id' => $pengajuan->id_pengajuan, 'jenis' => 'sertifikat', 'dokumen' => $sertifikat->id_sertifikat], false) }}">
                                {!! $svg('eye') !!} Lihat Dokumen
                            </a>
                        @elseif (!$sertifikat)
                            <div class="certificate-notice">
                                {!! $svg('info') !!}
                                Sertifikat dapat diproses setelah laporan akhir dikumpulkan.
                            </div>
                        @endif
                    </section>
                </div>
            </div>
            <footer class="page-footer">
                Dokumen resmi peserta dikelola oleh Dinas Pendidikan Provinsi Jawa Timur.
            </footer>
        </main>
    </div>
</div>

<script>
    (function () {
        var body = document.body;
        var btn = document.getElementById('menu-btn');
        var scrim = document.getElementById('scrim');
        var sidebar = document.getElementById('sidebar');
        if (!btn || !scrim || !sidebar) return;

        function setOpen(open) {
            body.classList.toggle('menu-open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            btn.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        }

        btn.addEventListener('click', function () {
            setOpen(!body.classList.contains('menu-open'));
        });

        scrim.addEventListener('click', function () { setOpen(false); });
        sidebar.addEventListener('click', function (event) {
            if (event.target.closest('a[href]')) setOpen(false);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && body.classList.contains('menu-open')) {
                setOpen(false);
                btn.focus();
            }
        });

        var media = window.matchMedia('(max-width: 700px)');
        var onChange = function (event) {
            if (!event.matches) setOpen(false);
        };
        if (media.addEventListener) media.addEventListener('change', onChange);
        else if (media.addListener) media.addListener(onChange);
    })();
</script>
</body>
</html>
