<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0a56d6">
    <title>Surat Keterangan - Dispendik Jatim</title>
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
            --border: #d9dce8;
            --bg: #f7f6ff;
            --sidebar-w: 260px;
        }

        html {
            -webkit-text-size-adjust: 100%;
        }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', Arial, Helvetica, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        body.menu-open {
            overflow: hidden;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        button,
        input {
            font-family: inherit;
        }

        .app {
            display: grid;
            grid-template-columns: var(--sidebar-w) minmax(0, 1fr);
            min-height: 100vh;
        }

        /* ================= SIDEBAR (Sama dengan Dashboard) ================= */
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

        .sidebar::before {
            content: "";
            position: absolute;
            top: 90px;
            right: -80px;
            width: 210px;
            height: 210px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.07);
            pointer-events: none;
        }

        .sidebar::after {
            content: "";
            position: absolute;
            bottom: -70px;
            left: -70px;
            width: 330px;
            height: 330px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.07);
            pointer-events: none;
        }

        .sidebar > * {
            position: relative;
            z-index: 1;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0 4px;
            margin-bottom: 26px;
        }

        .brand-logo {
            width: 52px;
            height: 76px;
            flex-shrink: 0;
            object-fit: contain;
        }

        .brand-tag {
            display: inline-block;
            margin-bottom: 5px;
            padding: 2px 8px;
            border-radius: 99px;
            background: rgba(255, 255, 255, 0.25);
            font-size: 8px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .brand-title {
            font-size: 13px;
            font-weight: 700;
            line-height: 1.2;
        }

        .brand-sub {
            margin-top: 3px;
            color: rgba(255, 255, 255, 0.82);
            font-size: 9px;
            line-height: 1.45;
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
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.2;
            text-decoration: none;
            text-align: left;
            cursor: pointer;
        }

        .nav-link svg {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.12);
        }

        .nav-link:focus-visible {
            outline: 2px solid #fff;
            outline-offset: 2px;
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

        .nav-bottom .nav-link {
            width: 100%;
        }

        /* Overlay menu (hanya HP/tablet) */
        .scrim {
            display: none;
        }

        /* ================= TOPBAR (Sama dengan Dashboard) ================= */
        .main {
            display: flex;
            flex-direction: column;
            min-width: 0;
            min-height: 100vh;
        }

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
            box-shadow: 0 2px 4px rgba(25, 35, 70, 0.05);
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .topbar-left > div {
            min-width: 0;
        }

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
            background: #fff;
            color: var(--blue2);
            cursor: pointer;
        }

        .menu-btn svg {
            width: 20px;
            height: 20px;
        }

        .topbar-title {
            margin: 0;
            overflow: hidden;
            color: var(--text);
            font-size: 16px;
            font-weight: 700;
            line-height: 1.25;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .topbar-sub {
            margin: 3px 0 0;
            color: var(--muted);
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 1px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            flex-shrink: 0;
            gap: 18px;
        }

        .user {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-info {
            text-align: right;
            line-height: 1.4;
        }

        .user-name {
            font-size: 12px;
            font-weight: 700;
        }

        .user-role {
            color: var(--muted);
            font-size: 11px;
            font-weight: 500;
        }

        .avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            overflow: hidden;
            border-radius: 50%;
            background: var(--blue2);
            color: #fff;
        }

        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .avatar svg {
            width: 16px;
            height: 16px;
        }

        .avatar-fallback {
            display: none;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
        }

        /* ================= KONTEN ================= */
        .content {
            flex: 1;
            width: 100%;
            max-width: 1320px;
            margin: 0 auto;
            padding: 28px 28px 40px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Notifikasi Flash Sukses (Tengah atas layar untuk desktop & mobile) */
        .flash-success {
            position: fixed;
            top: 85px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: max-content;
            max-width: calc(100vw - 32px);
            padding: 14px 20px;
            border: 1px solid #a7e3c0;
            border-radius: 10px;
            background: #e9f9ef;
            color: #166534;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.12);
            font-size: 12px;
            font-weight: 600;
            animation: toast-in 0.3s ease;
        }

        @keyframes toast-in {
            from {
                opacity: 0;
                transform: translate(-50%, -10px);
            }
            to {
                opacity: 1;
                transform: translate(-50%, 0);
            }
        }

        .page-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .page-title {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            color: var(--text);
            letter-spacing: -0.3px;
        }

        .page-description {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.55;
        }

        .status-summary {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            white-space: nowrap;
            box-shadow: 0 2px 6px rgba(25, 35, 70, 0.06);
        }

        .status-summary-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 9px;
            background: #e4eafb;
            color: var(--blue2);
            flex-shrink: 0;
        }

        .status-summary-icon svg {
            width: 18px;
            height: 18px;
        }

        .status-summary strong {
            display: block;
            font-size: 11px;
            letter-spacing: 0.4px;
            color: var(--text);
        }

        .status-summary small {
            color: var(--muted);
            font-size: 11px;
            display: block;
            margin-top: 2px;
        }

        .grid-top {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 2px 6px rgba(25, 35, 70, 0.08);
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .panel-heading {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .panel-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: #e4eafb;
            color: var(--blue2);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .panel-icon svg {
            width: 17px;
            height: 17px;
        }

        .panel-title {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
        }

        .panel-subtitle {
            margin: 0 0 14px;
            font-size: 12px;
            color: var(--muted);
            line-height: 1.6;
        }

        .stage-label {
            font-size: 10px;
            color: var(--blue2);
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .document-box {
            min-height: 136px;
            background: #f4f5f9;
            border: 1px solid #e6e8f2;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 18px;
            margin-bottom: 12px;
        }

        .document-box[role="button"],
        .upload-drop[role="button"] {
            cursor: pointer;
        }

        .document-box[role="button"]:focus-visible,
        .upload-drop[role="button"]:focus-visible {
            outline: 2px solid var(--blue2);
            outline-offset: 2px;
        }

        .document-box.available {
            background: #f1f7ff;
            border-color: #cfe0fc;
        }

        .document-icon {
            width: 40px;
            height: 40px;
            background: #fff;
            color: var(--muted);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            box-shadow: 0 2px 5px rgba(25, 35, 70, 0.06);
        }

        .document-box.available .document-icon {
            color: var(--blue2);
        }

        .document-box.uploaded .document-state {
            color: #15803d;
        }

        .btn-uploaded {
            color: #166534;
            background: #f0fdf4;
            border-color: #bbf7d0;
        }

        .btn-uploaded:disabled {
            opacity: 1;
            cursor: default;
        }

        .document-box.unavailable {
            background: #fff7ed;
            border-color: #fed7aa;
        }

        .document-box.unavailable .document-state {
            color: #c2410c;
        }

        .document-icon svg {
            width: 18px;
            height: 18px;
        }

        .document-state {
            font-size: 13px;
            font-weight: 700;
            color: var(--text);
        }

        .document-hint {
            font-size: 11px;
            color: var(--muted);
            line-height: 1.6;
            margin-top: 4px;
            max-width: 300px;
            overflow-wrap: anywhere;
        }

        .requirement {
            background: #f6f7fb;
            border-radius: 9px;
            padding: 12px 14px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-top: auto;
        }

        .requirement svg {
            width: 16px;
            height: 16px;
            color: var(--blue2);
            flex-shrink: 0;
            margin-top: 1px;
        }

        .requirement strong {
            display: block;
            font-size: 10px;
            letter-spacing: 0.3px;
            margin-bottom: 3px;
        }

        .requirement p {
            margin: 0;
            font-size: 11px;
            color: var(--muted);
            line-height: 1.55;
        }

        .panel-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px solid #eceef6;
        }

        .footer-note {
            font-size: 11px;
            color: var(--muted);
            line-height: 1.5;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 9px 15px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: #fff;
            color: var(--text);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease;
            white-space: nowrap;
        }

        .btn:hover {
            background: #f1f3fb;
        }

        .btn:focus-visible {
            outline: 2px solid var(--blue2);
            outline-offset: 2px;
        }

        .btn-primary {
            color: #fff;
            background: var(--blue2);
            border-color: var(--blue2);
        }

        .btn-primary:hover {
            background: var(--blue-hover);
        }

        .btn:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }

        .btn svg {
            width: 14px;
            height: 14px;
        }

        .upload-input {
            display: none;
        }

        .upload-drop {
            background: #f6f7fb;
            border: 1.5px dashed #cbd4e3;
            border-radius: 10px;
            min-height: 145px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            margin-bottom: 12px;
            cursor: pointer;
        }

        .upload-drop[hidden] {
            display: none;
        }

        .selected-file-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 145px;
            margin-bottom: 12px;
            padding: 20px;
            border: 1.5px dashed #bfdbfe;
            border-radius: 10px;
            background: #eff6ff;
            text-align: center;
            cursor: pointer;
        }

        .selected-file-card[hidden] {
            display: none;
        }

        .selected-file-card:focus-visible {
            outline: 2px solid var(--blue2);
            outline-offset: 2px;
        }

        .selected-file-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            margin-bottom: 10px;
            border-radius: 50%;
            background: #fff;
            color: var(--blue2);
        }

        .selected-file-icon svg {
            width: 22px;
            height: 22px;
        }

        .selected-file-name {
            max-width: 100%;
            color: var(--text);
            font-size: 15px;
            font-weight: 700;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .selected-file-meta {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: 11px;
        }

        .selected-file-card .btn {
            margin-top: 12px;
        }

        .upload-drop.drag-over,
        .selected-file-card.drag-over {
            background: #eef5ff;
            border-color: var(--blue2);
        }

        .upload-drop[aria-disabled="true"] {
            cursor: not-allowed;
        }

        .upload-drop svg {
            width: 24px;
            height: 24px;
            color: var(--muted);
            margin-bottom: 10px;
        }

        .upload-drop strong {
            font-size: 13px;
        }

        .upload-drop p {
            font-size: 11px;
            color: var(--muted);
            margin: 5px 0 0;
            line-height: 1.6;
        }

        .file-name {
            color: var(--blue2);
            font-weight: 700;
            font-size: 11px;
            margin-top: 8px;
            overflow-wrap: anywhere;
        }

        .upload-drop .btn {
            margin-top: 12px;
        }

        .file-name.error {
            color: #b91c1c;
        }

        .upload-feedback {
            margin-top: 10px;
            padding: 9px 11px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
        }

        .upload-feedback.success {
            color: #166534;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
        }

        .upload-feedback.error {
            color: #b91c1c;
            background: #fef2f2;
            border: 1px solid #fecaca;
        }

        .upload-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }

        .certificate-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-top: 4px;
        }

        .certificate-preview {
            min-height: 170px;
            background: #f4f5f9;
            border: 1px solid #e6e8f2;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 18px;
        }

        .certificate-preview.available {
            background: #f1f7ff;
            border-color: #cfe0fc;
        }

        .certificate-details {
            background: #f6f7fb;
            border-radius: 10px;
            padding: 14px 16px;
        }

        .certificate-details h4 {
            margin: 0 0 10px;
            font-size: 11px;
            letter-spacing: 0.3px;
            color: var(--text);
        }

        .detail-line {
            padding: 8px 0;
            border-bottom: 1px solid #e4e8ef;
        }

        .detail-line:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }

        .detail-line small {
            display: block;
            color: var(--muted);
            font-size: 10px;
            margin-bottom: 3px;
        }

        .detail-line strong {
            font-size: 12px;
            overflow-wrap: anywhere;
        }

        .alert {
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 12px;
            line-height: 1.6;
        }

        .alert-error {
            background: #fdeceb;
            border: 1px solid #f4b8b4;
            color: #b42318;
        }

        .alert-validation {
            background: #fff8e8;
            border: 1px solid #f3dfad;
            color: #946200;
        }

        .file-meta {
            font-size: 10px;
            color: var(--muted);
            margin-top: 6px;
            overflow-wrap: anywhere;
        }

        .document-box.available.uploaded > .btn {
            margin-top: 15px;
        }

        .optional-label {
            margin-left: auto;
            font-size: 10px;
            font-weight: 700;
            color: #b45309;
            background: #fff6e5;
            border: 1px solid #fbd9a0;
            padding: 3px 9px;
            border-radius: 99px;
            white-space: nowrap;
        }

        /* ================= LAYAR SEDANG (laptop kecil) ================= */
        @media (max-width: 1100px) {
            :root {
                --sidebar-w: 232px;
            }

            .content {
                padding: 24px 20px 36px;
            }
        }

        /* ================= TABLET & HP: SIDEBAR JADI MENU GESER ================= */
        @media (max-width: 900px) {
            .app {
                grid-template-columns: minmax(0, 1fr);
            }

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
                transition: transform 0.25s ease, visibility 0s linear 0.25s;
            }

            body.menu-open .sidebar {
                transform: none;
                visibility: visible;
                box-shadow: 0 0 40px rgba(0, 0, 0, 0.3);
                transition-delay: 0s;
            }

            .scrim {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 90;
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
                top: 0;
                z-index: 50;
                min-height: 60px;
                padding: 10px 16px;
            }

            .topbar-title {
                font-size: 14px;
            }

            .topbar-sub {
                font-size: 8px;
            }

            .content {
                padding: 18px 16px 32px;
                gap: 16px;
            }

            .grid-top {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .panel {
                padding: 18px 16px;
            }
        }

        /* ================= HP ================= */
        @media (max-width: 640px) {
            .user-info {
                display: none;
            }

            .topbar-right {
                gap: 10px;
            }

            .flash-success {
                top: 72px;
                width: calc(100vw - 24px);
                max-width: 380px;
            }

            .page-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .status-summary {
                width: 100%;
            }

            .page-title {
                font-size: 20px;
            }

            .certificate-grid {
                grid-template-columns: 1fr;
            }

            .panel-footer {
                align-items: flex-start;
                flex-direction: column;
            }

            .panel-footer .btn {
                width: 100%;
            }

            .upload-actions {
                justify-content: stretch;
            }

            .upload-actions .btn {
                width: 100%;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .sidebar,
            .scrim,
            .flash-success {
                transition: none;
                animation: none;
            }
        }
    </style>
</head>
<body>
@php
    $user = $peserta ?? auth('peserta')->user();
    $namaPeserta = $user?->nama ?? 'Peserta Magang';
    $jenjang = $user?->jenjang_pendidikan ?? null;
    $labelJenjang = $jenjang === 'SMK' ? 'Siswa SMK Terdaftar' : ($jenjang === 'MAHASISWA' ? 'Mahasiswa Terdaftar' : 'Peserta Magang');
    $fotoUrl = $user?->foto_profil_url;

    $rute = fn (string $nama, string $cadangan = '#') =>
        \Illuminate\Support\Facades\Route::has($nama) ? route($nama) : $cadangan;

    $urlBeranda = $rute('peserta.dashboard', url('/dashboard/pendaftar'));
    $urlDokumen = $rute('peserta.dokumen.index', '#');
    $urlSurat   = $rute('peserta.surat-keterangan', '#');
    $urlProfil  = $rute('peserta.profil', '#');
    $urlLogout  = $rute('logout', '#');

    $icons = [
        'home'   => '<path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9"></path><path d="M9 21v-7h6v7"></path>',
        'doc'    => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"></path><path d="M14 3v5h5M9 13h6M9 17h6"></path>',
        'badge'  => '<circle cx="12" cy="9" r="5"></circle><path d="m8.5 13.5-1.5 7.5 5-3 5 3-1.5-7.5"></path>',
        'user'   => '<circle cx="12" cy="8" r="3.5"></circle><path d="M5 20v-1.5a7 7 0 0 1 14 0V20z"></path>',
        'help'   => '<circle cx="12" cy="12" r="9"></circle><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 1-1 1.7"></path><circle cx="12" cy="17" r=".5"></circle>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><path d="m16 17 5-5-5-5M21 12H9"></path>',
        'menu'   => '<path d="M4 7h16M4 12h16M4 17h16"></path>',
    ];
    $svg = fn ($name) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($icons[$name] ?? '').'</svg>';

    $statusDiterima = $pengajuan->status_pengajuan === 'Diterima';

    $surat = $pengajuan->suratPenerimaan;
    $logbook = $pengajuan->logbook;
    $laporan = $pengajuan->laporanAkhir;
    $sertifikat = $pengajuan->sertifikatMagang;
    $logbookFileTersedia = (bool) ($logbookFileTersedia ?? false);
    $laporanFileTersedia = (bool) ($laporanFileTersedia ?? false);

    $jumlahDokumen = collect([
        $surat,
        $logbookFileTersedia ? $logbook : null,
        $laporanFileTersedia ? $laporan : null,
        $sertifikat,
    ])->filter()->count();

    $bolehUploadLaporan = $statusDiterima;
    $bolehGantiLaporan = $bolehUploadLaporan
        && ! $pengajuan->penilaian
        && ! $sertifikat;

    $formatUkuran = function ($ukuran) {
        if (!$ukuran) {
            return '-';
        }

        return $ukuran >= 1048576
            ? number_format($ukuran / 1048576, 2) . ' MB'
            : number_format($ukuran / 1024, 2) . ' KB';
    };
@endphp

<div class="app">

    {{-- ============ SIDEBAR (di HP/tablet menjadi menu geser) ============ --}}
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <img class="brand-logo"
                 src="{{ asset('images/logo.png') }}"
                 alt="Logo Dinas Pendidikan Jawa Timur"
                 onerror="this.style.display='none'">
            <div>
                <span class="brand-tag">DINDIK JATIM</span>
                <div class="brand-title">Student Portal</div>
                <div class="brand-sub">Dinas Pendidikan<br>Provinsi Jawa Timur</div>
            </div>
        </div>

        <nav class="nav" aria-label="Menu utama">
            <a href="{{ $urlBeranda }}" class="nav-link">{!! $svg('home') !!} Beranda</a>
            <a href="{{ $urlDokumen }}" class="nav-link">{!! $svg('doc') !!} Dokumen Magang</a>
            <a href="{{ $urlSurat }}" class="nav-link active" aria-current="page">{!! $svg('badge') !!} Surat Keterangan</a>
            <a href="{{ $urlProfil }}" class="nav-link">{!! $svg('user') !!} Profil</a>
        </nav>

        <div class="nav-bottom">
            <a href="{{ route('peserta.bantuan') }}" class="nav-link">{!! $svg('help') !!} Bantuan</a>
            <form action="{{ $urlLogout }}" method="POST">
                @csrf
                <button type="submit" class="nav-link">{!! $svg('logout') !!} Keluar</button>
            </form>
        </div>
    </aside>

    {{-- Latar gelap saat menu terbuka di HP --}}
    <div class="scrim" id="scrim" aria-hidden="true"></div>

    {{-- ============ KONTEN ============ --}}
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
                        <div class="user-name">Hai, {{ $namaPeserta }}</div>
                        <div class="user-role">Selamat datang kembali</div>
                    </div>
                    <div class="avatar" title="{{ $labelJenjang }}">
                        @if ($fotoUrl)
                            <img src="{{ $fotoUrl }}" alt="Foto profil {{ $namaPeserta }}"
                                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                            <span class="avatar-fallback" aria-hidden="true">{!! $svg('user') !!}</span>
                        @else
                            {!! $svg('user') !!}
                        @endif
                    </div>
                </div>
            </div>
        </header>

        <main class="content">

            @if (session('success'))
                <div class="flash-success" id="success-toast">
                    <span>&#10003;</span>
                    {{ session('success') }}
                </div>
            @endif

            <div class="page-heading">
                <div>
                    <h1 class="page-title">Surat Keterangan</h1>
                    <p class="page-description">
                        Unduh surat penerimaan, unggah logbook (opsional) dan laporan akhir di akhir masa magang,
                        lalu unduh sertifikat dari UPT TIKP.
                    </p>
                </div>

                <div class="status-summary">
                    <div class="status-summary-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="5" y="3" width="14" height="18" rx="2"></rect>
                            <path d="M9 8h6M9 12h6M9 16h3"></path>
                        </svg>
                    </div>
                    <div>
                        <strong>STATUS DOKUMEN</strong>
                        <small>{{ $jumlahDokumen }} dari 4 dokumen tersedia</small>
                    </div>
                </div>
            </div>

            @if (session('error'))
                <div class="alert alert-error" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-validation" role="alert">
                    <strong>Periksa kembali berkas yang diunggah:</strong>
                    <ul style="padding-left:18px; margin:6px 0 0;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- BARIS ATAS: SURAT PENERIMAAN DAN LOGBOOK --}}
            <div class="grid-top">

                {{-- SURAT PENERIMAAN --}}
                <section class="panel">
                    <div class="stage-label">Tahap Awal</div>

                    <div class="panel-heading">
                        <div class="panel-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <path d="M14 2v6h6"></path>
                                <path d="M8 13h8M8 17h8"></path>
                            </svg>
                        </div>
                        <h2 class="panel-title">Surat Keterangan Penerimaan Magang</h2>
                    </div>

                    <p class="panel-subtitle">
                        Dokumen legalitas sebagai bukti peserta telah lulus seleksi dan memperoleh
                        persetujuan untuk melaksanakan kegiatan magang.
                    </p>

                    @if ($surat && $surat->file_path)
                        <div class="document-box available">
                            <div class="document-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <path d="M14 2v6h6"></path>
                                </svg>
                            </div>
                            <div class="document-state">Surat Penerimaan Tersedia</div>
                            <div class="document-hint">
                                Nomor surat: {{ $surat->nomor_surat ?? '-' }}<br>
                                Diterbitkan:
                                {{ $surat->tanggal_terbit?->locale('id')->translatedFormat('d F Y') ?? '-' }}
                            </div>
                        </div>
                    @else
                        <div class="document-box">
                            <div class="document-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="4" y="11" width="16" height="11" rx="2"></rect>
                                    <path d="M8 11V7a4 4 0 1 1 8 0v4"></path>
                                </svg>
                            </div>
                            <div class="document-state">Dokumen Belum Tersedia</div>
                            <div class="document-hint">
                                Surat penerimaan akan tersedia setelah diterbitkan oleh Admin UPT TIKP.
                            </div>
                        </div>
                    @endif

                    <div class="requirement">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M12 11v5M12 8h.01"></path>
                        </svg>
                        <div>
                            <strong>PERSYARATAN PENERBITAN</strong>
                            <p>
                                Surat diterbitkan setelah pihak UPT TIKP menyetujui
                                peserta dan menyelesaikan tahapan administrasi.
                            </p>
                        </div>
                    </div>

                    <div class="panel-footer">
                        <span class="footer-note">Dokumen resmi dari UPT TIKP</span>

                        @if ($surat && $surat->file_path)
                            <a href="{{ route('peserta.surat-keterangan.lihat', 'surat-penerimaan') }}"
                               class="btn btn-primary">
                                Unduh PDF
                            </a>
                        @else
                            <button type="button" class="btn" disabled>
                                Unduh PDF
                            </button>
                        @endif
                    </div>
                </section>

                {{-- LOGBOOK --}}
                <section class="panel">
                    <div class="stage-label">Tahap Akhir - Opsional</div>

                    <div class="panel-heading">
                        <div class="panel-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v16H6a2 2 0 0 1-2-2z"></path>
                                <path d="M8 7h8M8 11h8M8 15h5"></path>
                            </svg>
                        </div>
                        <h2 class="panel-title">Unggah Logbook Magang</h2>
                        <span class="optional-label">Opsional</span>
                    </div>

                    <p class="panel-subtitle">
                        Unggah sebuah file PDF berisi rekap seluruh kegiatan magang per minggu.
                        Dikumpulkan di akhir magang sebelum laporan akhir (opsional).
                        Ukuran file maksimal 5 MB.
                    </p>

                    <div class="requirement">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M12 11v5M12 8h.01"></path>
                        </svg>
                        <div>
                            <strong>KETENTUAN LOGBOOK</strong>
                            <p>
                                Logbook diunggah satu kali dalam bentuk PDF berisi rekap
                                seluruh kegiatan mingguan selama magang.
                            </p>
                        </div>
                    </div>

                    @if ($logbookFileTersedia)
                        <div class="document-box available uploaded">
                            <div class="document-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <path d="M14 2v6h6M8 13h8M8 17h5"></path>
                                </svg>
                            </div>
                            <div class="document-state">Logbook Berhasil Diunggah</div>
                            <div class="document-hint">
                                <strong>{{ $logbook->nama_berkas }}</strong><br>
                                Tanggal unggah:
                                {{ $logbook->tanggal_unggah
                                    ? $logbook->tanggal_unggah->locale('id')->translatedFormat('d F Y, H:i') . ' WIB'
                                    : '-' }}
                            </div>
                            <div class="file-meta">
                                Ukuran: {{ $formatUkuran($logbook->ukuran_berkas) }}
                            </div>
                            <a href="{{ route('peserta.surat-keterangan.lihat', 'logbook') }}?preview=1"
                               class="btn btn-primary" target="_blank" rel="noopener noreferrer">
                                Lihat Berkas
                            </a>
                        </div>
                        @if (session('logbook_upload_success'))
                            <div class="upload-feedback success" role="status">
                                {{ session('logbook_upload_success') }}
                            </div>
                        @endif
                        <div class="panel-footer upload-panel-footer">
                            <button type="button" class="btn btn-uploaded" disabled>Terunggah ✓</button>
                        </div>
                    @else
                        @if ($logbook)
                            <div class="document-box unavailable">
                                <div class="document-icon">{!! $svg('doc') !!}</div>
                                <div class="document-state">File Tidak Tersedia</div>
                                <div class="document-hint">
                                    {{ $logbook->nama_berkas }}<br>
                                    Data unggahan ada, tetapi file tidak ditemukan di penyimpanan.
                                </div>
                            </div>
                        @endif

                        @if ($statusDiterima)
                            <form id="logbookForm"
                                  action="{{ route('peserta.surat-keterangan.logbook') }}"
                                  method="POST" enctype="multipart/form-data">
                                @csrf
                                <input
                                    type="file"
                                    name="file"
                                    id="logbookFile"
                                    class="upload-input"
                                    accept=".pdf,application/pdf"
                                    required
                                >
                                <div class="upload-drop" id="logbookUploadArea"
                                     role="group" aria-label="Area unggah logbook"
                                     aria-controls="logbookFile">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                         stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <path d="m7 10 5 5 5-5M12 15V3"></path>
                                    </svg>
                                    <strong>Seret berkas ke sini atau pilih berkas</strong>
                                    <p>Format PDF · Maksimal 5 MB</p>
                                    <button type="button" class="btn btn-primary"
                                            onclick="document.getElementById('logbookFile').click()">
                                        Pilih Berkas
                                    </button>
                                    <div class="file-name" id="logbookFileName" aria-live="polite"></div>
                                </div>
                                <div class="selected-file-card" id="logbookSelectedFileCard"
                                     role="group" tabindex="0"
                                     aria-label="Berkas Logbook dipilih. Klik atau tekan Enter untuk mengganti file."
                                     aria-controls="logbookFile" hidden>
                                    <div class="selected-file-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                             stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 16V4M7 9l5-5 5 5M4 20h16"></path>
                                        </svg>
                                    </div>
                                    <strong class="selected-file-name" id="logbookSelectedFileName"
                                            aria-live="polite"></strong>
                                    <p class="selected-file-meta" id="logbookSelectedFileMeta"></p>
                                    <a class="btn btn-primary" id="logbookPreviewSelected"
                                       target="_blank" rel="noopener noreferrer"
                                       aria-disabled="true" tabindex="-1">Lihat Berkas</a>
                                </div>
                                @if (session('logbook_upload_error'))
                                    <div class="upload-feedback error" id="logbookUploadError" role="alert">
                                        {{ session('logbook_upload_error') }}
                                    </div>
                                @elseif ($errors->hasBag('logbook') && $errors->getBag('logbook')->has('file'))
                                    <div class="upload-feedback error" id="logbookUploadError" role="alert">
                                        {{ $errors->getBag('logbook')->first('file') }}
                                    </div>
                                @endif
                                <div class="panel-footer upload-panel-footer">
                                    <button type="submit" class="btn btn-primary"
                                            id="submitLogbook" disabled>
                                        Unggah Logbook
                                    </button>
                                </div>
                            </form>
                        @else
                            <div class="upload-drop" aria-disabled="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <path d="m7 10 5 5 5-5M12 15V3"></path>
                                </svg>
                                <strong>Seret berkas ke sini atau pilih berkas</strong>
                                <p>Format PDF · Maksimal 5 MB. Unggah tersedia setelah peserta diterima.</p>
                                <button type="button" class="btn btn-primary" disabled>Pilih Berkas</button>
                            </div>
                            <div class="panel-footer upload-panel-footer">
                                <button type="button" class="btn btn-primary" disabled>Unggah Logbook</button>
                            </div>
                        @endif
                    @endif
                </section>
            </div>

            {{-- LAPORAN AKHIR --}}
            <section class="panel">
                <div class="stage-label">Tahap Akhir - Langkah 1</div>

                <div class="panel-heading">
                    <div class="panel-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <path d="M14 2v6h6"></path>
                            <path d="M8 13h8M8 17h8"></path>
                        </svg>
                    </div>
                    <h2 class="panel-title">Unggah Laporan Akhir Magang</h2>
                </div>

                <p class="panel-subtitle">
                    Unggah laporan akhir kegiatan magang Anda. Laporan wajib diunggah
                    agar UPT TIKP dapat menerbitkan sertifikat. Ukuran file maksimal 5 MB.
                </p>

                @if ($laporanFileTersedia)
                    <div class="document-box available uploaded">
                        <div class="document-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <path d="M14 2v6h6M8 13h8M8 17h5"></path>
                            </svg>
                        </div>
                        <div class="document-state">Dokumen Berhasil Diunggah</div>
                        <div class="document-hint">
                            <strong>{{ $laporan->nama_berkas }}</strong><br>
                            Tanggal unggah:
                            {{ $laporan->tanggal_unggah
                                ? $laporan->tanggal_unggah->locale('id')->translatedFormat('d F Y, H:i') . ' WIB'
                                : '-' }}
                        </div>
                        <div class="file-meta">
                            Ukuran: {{ $formatUkuran($laporan->ukuran_berkas) }}
                        </div>
                        <a href="{{ route('peserta.surat-keterangan.lihat', 'laporan-akhir') }}?preview=1"
                           class="btn btn-primary" target="_blank" rel="noopener noreferrer">
                            Lihat Berkas
                        </a>
                    </div>
                    @if (session('laporan_upload_success'))
                        <div class="upload-feedback success" role="status">
                            {{ session('laporan_upload_success') }}
                        </div>
                    @endif
                @elseif ($laporan)
                    <div class="document-box unavailable">
                        <div class="document-icon">{!! $svg('doc') !!}</div>
                        <div class="document-state">File Tidak Tersedia</div>
                        <div class="document-hint">
                            {{ $laporan->nama_berkas }}<br>
                            Data unggahan ada, tetapi file tidak ditemukan di penyimpanan.
                        </div>
                    </div>
                @endif

                <div class="requirement">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M12 11v5M12 8h.01"></path>
                    </svg>
                    <div>
                        <strong>KETENTUAN UNGGAH</strong>
                        <p>
                            Pastikan laporan akhir sudah lengkap sebelum dikirim untuk diperiksa Admin UPT TIKP.
                        </p>
                    </div>
                </div>

                @if (!$laporanFileTersedia && (!$laporan || $bolehGantiLaporan))
                    <form id="laporanAkhirForm"
                          action="{{ route('peserta.surat-keterangan.laporan') }}"
                          method="POST" enctype="multipart/form-data">
                        @csrf

                        <input
                            type="file"
                            name="file"
                            id="laporanFile"
                            class="upload-input"
                            accept=".pdf,application/pdf"
                            @disabled(!$bolehUploadLaporan)
                            required
                        >

                        <div class="upload-drop" id="laporanUploadArea"
                             role="group" aria-label="Area unggah laporan akhir"
                             aria-controls="laporanFile" @if (!$bolehUploadLaporan) aria-disabled="true" @endif>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <path d="m7 10 5 5 5-5M12 15V3"></path>
                            </svg>
                            <strong>Seret berkas ke sini atau pilih berkas</strong>
                            <p>
                                Format PDF · Maksimal 5 MB.
                                @if (!$bolehUploadLaporan)
                                    Unggah tersedia setelah peserta diterima.
                                @endif
                            </p>
                            <button type="button" class="btn btn-primary" id="pilihLaporan"
                                    @disabled(!$bolehUploadLaporan)
                                    onclick="document.getElementById('laporanFile').click()">
                                Pilih Berkas
                            </button>
                            <div class="file-name" id="laporanFileName" aria-live="polite"></div>
                        </div>
                        <div class="selected-file-card" id="laporanSelectedFileCard"
                             role="group" tabindex="0"
                             aria-label="Berkas Laporan Akhir dipilih. Klik atau tekan Enter untuk mengganti file."
                             aria-controls="laporanFile" hidden>
                            <div class="selected-file-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 16V4M7 9l5-5 5 5M4 20h16"></path>
                                </svg>
                            </div>
                            <strong class="selected-file-name" id="laporanSelectedFileName"
                                    aria-live="polite"></strong>
                            <p class="selected-file-meta" id="laporanSelectedFileMeta"></p>
                            <a class="btn btn-primary" id="laporanPreviewSelected"
                               target="_blank" rel="noopener noreferrer"
                               aria-disabled="true" tabindex="-1">Lihat Berkas</a>
                        </div>

                        @if (session('laporan_upload_error'))
                            <div class="upload-feedback error" id="laporanUploadError" role="alert">
                                {{ session('laporan_upload_error') }}
                            </div>
                        @elseif ($errors->hasBag('laporan') && $errors->getBag('laporan')->has('file'))
                            <div class="upload-feedback error" id="laporanUploadError" role="alert">
                                {{ $errors->getBag('laporan')->first('file') }}
                            </div>
                        @endif

                        <div class="panel-footer upload-panel-footer">
                            <button type="submit" class="btn btn-primary" id="submitLaporan" disabled>
                                Unggah Laporan Akhir
                            </button>
                        </div>
                    </form>
                @endif

                @if ($laporanFileTersedia)
                    <div class="panel-footer upload-panel-footer">
                        <button type="button" class="btn btn-uploaded" disabled>Terunggah ✓</button>
                    </div>
                @elseif ($laporan && !$bolehGantiLaporan)
                    <div class="panel-footer upload-panel-footer">
                        <button type="button" class="btn btn-primary" disabled>Unggah Laporan Akhir</button>
                    </div>
                @endif
            </section>

            {{-- SURAT KETERANGAN SELESAI DAN SERTIFIKAT --}}
            <section class="panel">
                <div class="stage-label">Tahap Akhir - Langkah 2</div>

                <div class="panel-heading">
                    <div class="panel-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="8" r="6"></circle>
                            <path d="m8 13-1 9 5-3 5 3-1-9"></path>
                        </svg>
                    </div>
                    <h2 class="panel-title">Surat Keterangan Selesai &amp; Sertifikat</h2>
                    @if ($sertifikat && $sertifikat->file_path)
                        <span class="optional-label" style="color:#15803d;background:#e9f9ef;border-color:#a7e3c0;">
                            Tersedia
                        </span>
                    @endif
                </div>

                <div class="certificate-grid">
                    <div class="certificate-preview {{ $sertifikat && $sertifikat->file_path ? 'available' : '' }}">
                        <div class="document-icon">
                            @if ($sertifikat && $sertifikat->file_path)
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m5 12 4 4L19 6"></path>
                                </svg>
                            @else
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="4" y="11" width="16" height="11" rx="2"></rect>
                                    <path d="M8 11V7a4 4 0 1 1 8 0v4"></path>
                                </svg>
                            @endif
                        </div>

                        <div class="document-state">
                            {{ $sertifikat && $sertifikat->file_path ? 'Sertifikat Tersedia' : 'Sertifikat Terkunci' }}
                        </div>

                        <div class="document-hint">
                            @if ($sertifikat && $sertifikat->file_path)
                                Sertifikat magang Anda telah diterbitkan.
                            @else
                                Sertifikat akan tersedia setelah proses penilaian dan penerbitan oleh UPT TIKP.
                            @endif
                        </div>
                    </div>

                    <div class="certificate-details">
                        <h4>SYARAT SERTIFIKAT TERBIT</h4>

                        <div class="detail-line">
                            <small>Laporan akhir</small>
                            <strong>
                                {{ $laporan && $laporan->file_path ? 'Sudah diunggah' : 'Belum diunggah' }}
                            </strong>
                        </div>

                        <div class="detail-line">
                            <small>Nilai akhir</small>
                            <strong>
                                {{ $pengajuan->penilaian
                                    ? number_format((float) $pengajuan->penilaian->nilai_akhir, 2, ',', '.')
                                    : 'Menunggu penilaian UPT TIKP' }}
                            </strong>
                        </div>

                        @if ($pengajuan->penilaian?->predikat)
                            <div class="detail-line">
                                <small>Predikat</small>
                                <strong>{{ $pengajuan->penilaian->predikat }}</strong>
                            </div>
                        @endif

                        <div class="detail-line">
                            <small>Nomor sertifikat</small>
                            <strong>{{ $sertifikat->nomor_sertifikat ?? 'Belum diterbitkan' }}</strong>
                        </div>

                        <div class="detail-line">
                            <small>Tanggal terbit</small>
                            <strong>
                                {{ $sertifikat?->tanggal_terbit?->locale('id')->translatedFormat('d F Y') ?? '-' }}
                            </strong>
                        </div>

                        @if ($sertifikat?->pejabat_penandatangan)
                            <div class="detail-line">
                                <small>Pejabat penandatangan</small>
                                <strong>{{ $sertifikat->pejabat_penandatangan }}</strong>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="panel-footer">
                    <span class="footer-note">
                        Sertifikat diterbitkan oleh Admin UPT TIKP.
                    </span>

                    @if ($sertifikat && $sertifikat->file_path)
                        <div class="upload-actions">
                            <a href="{{ route('peserta.surat-keterangan.lihat', 'sertifikat') }}?preview=1"
                               class="btn" target="_blank" rel="noopener noreferrer">
                                Lihat Sertifikat
                            </a>
                            <a href="{{ route('peserta.surat-keterangan.lihat', 'sertifikat') }}"
                               class="btn btn-primary">
                                Unduh Sertifikat
                            </a>
                        </div>
                    @else
                        <button type="button" class="btn" disabled>
                            Unduh Sertifikat
                        </button>
                    @endif
                </div>
            </section>

        </main>
    </div>
</div>

<script>
    // Notifikasi sukses hilang otomatis setelah 4 detik
    (function () {
        var toast = document.getElementById('success-toast');
        if (!toast) return;

        setTimeout(function () {
            toast.style.transition = 'opacity 0.4s ease';
            toast.style.opacity = '0';
            setTimeout(function () { toast.remove(); }, 400);
        }, 4000);
    })();

    // Menu geser untuk HP / tablet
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

        sidebar.addEventListener('click', function (e) {
            if (e.target.closest('a[href]')) setOpen(false);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && body.classList.contains('menu-open')) {
                setOpen(false);
                btn.focus();
            }
        });

        var mq = window.matchMedia('(max-width: 900px)');
        var onChange = function (e) { if (!e.matches) setOpen(false); };
        if (mq.addEventListener) { mq.addEventListener('change', onChange); }
        else if (mq.addListener) { mq.addListener(onChange); }
    })();

    function hubungkanAreaUnggah(areaId, inputId) {
        const area = document.getElementById(areaId);
        const input = document.getElementById(inputId);

        if (!area || !input || input.disabled) return;

        area.addEventListener('click', function (event) {
            if (event.target.closest('button, a, input, select, textarea')) return;
            input.click();
        });
    }

    function aktifkanSeretBerkas(areaId, inputId) {
        const area = document.getElementById(areaId);
        const input = document.getElementById(inputId);

        if (!area || !input || input.disabled) return;

        area.addEventListener('dragover', function (event) {
            event.preventDefault();
            area.classList.add('drag-over');
        });

        area.addEventListener('dragleave', function () {
            area.classList.remove('drag-over');
        });

        area.addEventListener('drop', function (event) {
            event.preventDefault();
            area.classList.remove('drag-over');

            const droppedFiles = event.dataTransfer.files;
            if (!droppedFiles.length) return;

            const transfer = new DataTransfer();
            transfer.items.add(droppedFiles[0]);
            input.files = transfer.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    hubungkanAreaUnggah('logbookUploadArea', 'logbookFile');
    hubungkanAreaUnggah('laporanUploadArea', 'laporanFile');
    aktifkanSeretBerkas('logbookUploadArea', 'logbookFile');
    aktifkanSeretBerkas('laporanUploadArea', 'laporanFile');

    function aturInputFile(inputId, nameId, submitId) {
        const input = document.getElementById(inputId);
        const name = document.getElementById(nameId);
        const submit = document.getElementById(submitId);
        const error = document.getElementById(inputId.replace('File', 'UploadError'));
        const maxSizeBytes = 5 * 1024 * 1024;
        const sizeError = 'Ukuran file melebihi batas maksimal 5 MB.';

        if (!input || !name || !submit) return;

        input.addEventListener('change', function () {
            if (error) error.hidden = true;
            name.classList.remove('error');

            if (this.files.length > 0) {
                const file = this.files[0];
                const isPdf = /\.pdf$/i.test(file.name);

                if (!isPdf) {
                    this.value = '';
                    name.textContent = 'Berkas harus berformat PDF.';
                    name.classList.add('error');
                    submit.disabled = true;
                    return;
                }

                if (file.size > maxSizeBytes) {
                    this.value = '';
                    name.textContent = sizeError;
                    name.classList.add('error');
                    submit.disabled = true;
                    return;
                }

                name.textContent = 'File dipilih: ' + file.name;
                submit.disabled = false;
            } else {
                name.textContent = '';
                submit.disabled = true;
            }
        });
    }

    aturInputFile('logbookFile', 'logbookFileName', 'submitLogbook');
    aturInputFile('laporanFile', 'laporanFileName', 'submitLaporan');

    function siapkanPratinjauFile(inputId, uploadAreaId, selectedCardId, selectedNameId,
        selectedMetaId, previewLinkId, fileNameId, submitId, statusText) {
        const input = document.getElementById(inputId);
        const uploadArea = document.getElementById(uploadAreaId);
        const selectedCard = document.getElementById(selectedCardId);
        const selectedName = document.getElementById(selectedNameId);
        const selectedMeta = document.getElementById(selectedMetaId);
        const previewLink = document.getElementById(previewLinkId);
        const fileName = document.getElementById(fileNameId);
        const submit = document.getElementById(submitId);

        if (!input || !uploadArea || !selectedCard || !selectedName ||
            !selectedMeta || !previewLink || !fileName || !submit) return;

        let previewUrl = null;

        function clearPreview() {
            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }

            previewLink.removeAttribute('href');
            previewLink.setAttribute('aria-disabled', 'true');
            previewLink.tabIndex = -1;
        }

        input.addEventListener('change', function () {
            const file = input.files && input.files[0];

            if (!file || submit.disabled) {
                selectedCard.hidden = true;
                uploadArea.hidden = false;
                clearPreview();
                return;
            }

            clearPreview();
            previewUrl = URL.createObjectURL(file);
            previewLink.href = previewUrl;
            previewLink.removeAttribute('aria-disabled');
            previewLink.removeAttribute('tabindex');

            selectedName.textContent = file.name;
            selectedMeta.textContent = statusText + ' · ' +
                (file.size / (1024 * 1024)).toLocaleString('id-ID', {
                    minimumFractionDigits: 1,
                    maximumFractionDigits: 1,
                }) + ' MB · PDF';
            fileName.textContent = '';
            selectedCard.hidden = false;
            uploadArea.hidden = true;
        });

        selectedCard.addEventListener('click', function (event) {
            if (event.target.closest('a, button')) return;
            input.click();
        });

        selectedCard.addEventListener('keydown', function (event) {
            if (
                event.target === selectedCard &&
                (event.key === 'Enter' || event.key === ' ')
            ) {
                event.preventDefault();
                input.click();
            }
        });
    }

    siapkanPratinjauFile(
        'logbookFile',
        'logbookUploadArea',
        'logbookSelectedFileCard',
        'logbookSelectedFileName',
        'logbookSelectedFileMeta',
        'logbookPreviewSelected',
        'logbookFileName',
        'submitLogbook',
        'File dipilih'
    );
    siapkanPratinjauFile(
        'laporanFile',
        'laporanUploadArea',
        'laporanSelectedFileCard',
        'laporanSelectedFileName',
        'laporanSelectedFileMeta',
        'laporanPreviewSelected',
        'laporanFileName',
        'submitLaporan',
        'File siap diunggah'
    );
    aktifkanSeretBerkas('logbookSelectedFileCard', 'logbookFile');
    aktifkanSeretBerkas('laporanSelectedFileCard', 'laporanFile');

    const logbookForm = document.getElementById('logbookForm');
    const submitLogbook = document.getElementById('submitLogbook');
    if (logbookForm && submitLogbook) {
        logbookForm.addEventListener('submit', function () {
            submitLogbook.disabled = true;
        });
    }

    const laporanForm = document.getElementById('laporanAkhirForm');
    const submitLaporan = document.getElementById('submitLaporan');
    if (laporanForm && submitLaporan) {
        laporanForm.addEventListener('submit', function () {
            submitLaporan.disabled = true;
        });
    }
</script>

</body>
</html>