<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mode Demo Cepat — SIM-MBG</title>
    <link rel="icon" href="{{ asset('assets/icons/logo.svg') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

    <link rel="stylesheet" href="{{ asset('css/reset.css') }}">
    <link rel="stylesheet" href="{{ asset('css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages/login.css') }}">
</head>
<body class="auth-body">
    <div class="ambient-decorations" aria-hidden="true">
        <div class="ambient-ellipse-secondary"></div>
        <div class="ambient-ellipse-accent"></div>
    </div>

    <header class="auth-header">
        <div class="container auth-nav-container">
            <a href="{{ route('landing') }}" class="student-navbar-brand logo-nav" aria-label="SIM-MBG Beranda">
                <img src="{{ asset('assets/icons/logo.svg') }}" alt="Logo SIM-MBG" width="52" height="48">
                <span class="student-brand-title logo-brand-text">SIM-MBG</span>
            </a>
            <a href="{{ route('login') }}" class="auth-back-link">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
                <span>Kembali ke Masuk</span>
            </a>
        </div>
    </header>

    <main class="auth-main">
        <div class="auth-container">
            <div class="auth-card">
                <div class="auth-card-header">
                    <div class="auth-logo-badge demo-logo-badge">
                        <span class="material-symbols-outlined demo-badge-icon" aria-hidden="true">bolt</span>
                    </div>
                    <h1 class="auth-title">Mode Demo Cepat</h1>
                    <p class="auth-subtitle">Pilih peran di bawah ini untuk langsung masuk ke dashboard SIM-MBG tanpa mengisi kata sandi.</p>
                </div>

                @if ($errors->any())
                    <div class="auth-alert error" role="alert">
                        <span class="material-symbols-outlined auth-alert-icon" aria-hidden="true">error</span>
                        <span class="auth-alert-text">{{ $errors->first() }}</span>
                    </div>
                @endif

                @php
                    $roleCards = [
                        [
                            'role' => 'student',
                            'title' => 'Siswa',
                            'icon' => 'school',
                            'description' => 'Pilih menu harian, kelola profil alergi, dan lihat riwayat pengambilan.',
                            'badgeClass' => 'demo-icon-student',
                        ],
                        [
                            'role' => 'sppg',
                            'title' => 'Petugas SPPG',
                            'icon' => 'restaurant',
                            'description' => 'Kelola siklus menu, verifikasi pilihan siswa, dan pantau evaluasi gizi.',
                            'badgeClass' => 'demo-icon-sppg',
                        ],
                        [
                            'role' => 'admin',
                            'title' => 'Administrator',
                            'icon' => 'admin_panel_settings',
                            'description' => 'Pantau ringkasan sistem, data sekolah, unit SPPG, dan akun pengguna.',
                            'badgeClass' => 'demo-icon-admin',
                        ],
                    ];
                @endphp

                <div class="demo-role-list">
                    @foreach ($roleCards as $card)
                        @php
                            $account = $demoAccounts[$card['role']] ?? null;
                        @endphp
                        <form action="{{ route('demo.login') }}" method="POST" class="demo-role-form">
                            @csrf
                            <input type="hidden" name="role" value="{{ $card['role'] }}">
                            <button
                                type="submit"
                                class="demo-role-card"
                                @disabled(! $account)
                            >
                                <span class="demo-role-icon {{ $card['badgeClass'] }}">
                                    <span class="material-symbols-outlined" aria-hidden="true">{{ $card['icon'] }}</span>
                                </span>
                                <span class="demo-role-content">
                                    <span class="demo-role-title-row">
                                        <span class="demo-role-title">{{ $card['title'] }}</span>
                                        @if ($account)
                                            <span class="demo-role-username">{{ '@' . $account->username }}</span>
                                        @else
                                            <span class="demo-role-unavailable">Belum tersedia</span>
                                        @endif
                                    </span>
                                    <span class="demo-role-desc">{{ $card['description'] }}</span>
                                    @if ($account)
                                        <span class="demo-role-account">{{ $account->full_name }}@if ($account->institution) &middot; {{ $account->institution }}@endif</span>
                                    @endif
                                </span>
                                <span class="material-symbols-outlined demo-role-arrow" aria-hidden="true">arrow_forward</span>
                            </button>
                        </form>
                    @endforeach
                </div>

                <div class="auth-card-footer">
                    <p class="auth-register-text">Ingin masuk dengan kredensial lain? <a href="{{ route('login') }}" class="auth-register-link">Masuk Manual</a></p>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
