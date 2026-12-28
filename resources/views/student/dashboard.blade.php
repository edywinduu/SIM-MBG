<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard Siswa — SIM-MBG</title>
    <link rel="icon" href="{{ asset('assets/icons/logo.svg') }}">

    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

    
    <link rel="stylesheet" href="{{ asset('css/reset.css') }}">
    <link rel="stylesheet" href="{{ asset('css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages/siswa.css') }}?v={{ filemtime(public_path('css/pages/siswa.css')) }}">
</head>
<body id="dashboardPage">
    
    <div class="ambient-decorations" aria-hidden="true">
        <div class="ambient-ellipse-secondary"></div>
        <div class="ambient-ellipse-accent"></div>
    </div>

    
    <header class="main-header">
        <div class="container nav-container">
            <a href="{{ route('student.dashboard') }}" class="student-navbar-brand" aria-label="SIM-MBG Dashboard">
                <img src="{{ asset('assets/icons/logo.svg') }}" alt="Logo SIM-MBG" width="52" height="48">
                <span class="student-brand-title">SIM-MBG</span>
            </a>

            
            <nav class="nav-links" id="mainNav">
                <ul class="student-nav-menu">
                    <li><a href="{{ route('student.dashboard') }}" class="student-nav-btn {{ request()->routeIs('student.dashboard') ? 'active' : '' }}">Dashboard</a></li>
                    <li><a href="{{ route('student.menu') }}" class="student-nav-btn {{ request()->routeIs('student.menu') ? 'active' : '' }}">Pilih Menu</a></li>
                    <li><a href="{{ route('student.history') }}" class="student-nav-btn {{ request()->routeIs('student.history') ? 'active' : '' }}">Riwayat & Ulasan</a></li>
                    <li><a href="{{ route('student.profile') }}" class="student-nav-btn {{ request()->routeIs('student.profile') ? 'active' : '' }}">Profil Saya</a></li>
                </ul>
            </nav>

            
            <div class="nav-actions">
                @php
                    $authUser = Auth::user();
                    $displayName = $authUser?->full_name ?: ($authUser?->username ?? 'Siswa');
                    $initial = strtoupper(substr($displayName, 0, 1));
                    $navPic = ($student ?? $authUser?->student)?->profile_picture_url ?? null;
                @endphp
                <a href="{{ route('student.profile') }}" class="student-user-chip" title="Lihat Profil Saya">
                    <div class="student-user-avatar">
                        @if ($navPic)
                            <img src="{{ $navPic }}" alt="Foto Profil">
                        @else
                            {{ $initial }}
                        @endif
                    </div>
                    <div class="student-user-meta">
                        <span class="student-user-name student-display-name">{{ $displayName }}</span>
                        <span class="student-user-role">Siswa</span>
                    </div>
                </a>

                <a href="{{ route('landing') }}" class="btn btn-secondary btn-sm" title="Beranda">
                    <span class="material-symbols-outlined" style="font-size: 18px;">home</span>
                </a>
                <form action="{{ route('logout') }}" method="POST" style="display: contents;">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm" id="logoutBtn" title="Keluar">
                        <span class="material-symbols-outlined" style="font-size: 18px;">logout</span>
                    </button>
                </form>

                
                <button type="button" class="mobile-nav-toggle" aria-controls="mainNav" aria-expanded="false" aria-label="Buka Menu Navigasi">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </header>

    
    <main class="student-main-content">
        <div class="container">
            
            <section class="student-header-banner">
                <h1 class="student-welcome-h1">Selamat Pagi, <span class="student-display-name">{{ auth()->user()->full_name }}</span></h1>
                <div class="student-meta-subtitle">
                    <div class="student-meta-item">
                        <span class="material-symbols-outlined" style="color: var(--color-primary); font-size: 18px;">calendar_today</span>
                        <span>{{ now()-> translatedFormat('l, d F Y')}}</span>
                    </div>
                    <div class="student-meta-item">
                        <span class="material-symbols-outlined" style="color: var(--color-primary); font-size: 18px;">school</span>
                        <span class="student-display-school">{{ auth()->user()->institution }}</span>
                    </div>
                    <span class="student-meta-badge">{{ $student?->class_name ?? 'Error' }}</span>
                </div>
            </section>
            <div class="dashboard-grid">
                
                <div class="dashboard-left-col">
                    
                    <article class="distribusi-card">
                        <div class="card-top-title">
                            <h2 class="section-title-sm">
                                <span class="material-symbols-outlined" style="color: var(--color-primary);">lunch_dining</span>
                                <span>Distribusi Makan Siang</span>
                            </h2>
                            <span class="badge badge-primary">{{ ($isAfterDistribution ?? false) ? 'Distribusi Selesai' : 'Sesuai Jadwal' }}</span>
                        </div>

                        <div class="time-badge-box">
                            <div class="time-info-left">
                                <div class="time-icon-circle">
                                    <span class="material-symbols-outlined">schedule</span>
                                </div>
                                <div>
                                    <div class="time-val">{{ $distributionTime ?? '11:30 - 12:30 WITA' }}</div>
                                    <div class="time-loc">Lokasi: Kantin Sekolah / Ruang Makan Kelas</div>
                                </div>
                            </div>
                        </div>

                        @if ($canReviewToday ?? false)
                            <button
                                type="button"
                                class="btn btn-primary dashboard-review-btn"
                                id="dashboardReviewBtn"
                                data-menu-id="{{ $todaySelectedMenu->id }}"
                                data-menu-name="{{ $todaySelectedMenu->name }}"
                                data-review-id="{{ $todayReview?->id ?? '' }}"
                                data-rating="{{ $todayReview?->rating ?? 5 }}"
                                data-comment="{{ $todayReview?->comment ?? '' }}"
                            >
                                <span class="material-symbols-outlined">rate_review</span>
                                <span id="dashboardReviewBtnText">
                                    {{ $todayReview ? "Ubah Ulasan Makanan (★ {$todayReview->rating}.0)" : 'Tulis Ulasan Makanan' }}
                                </span>
                            </button>
                        @endif
                    </article>

                    
                    <article class="notice-card">
                        <div class="tomorrow-action-box">
                            <div class="tomorrow-meta">
                                <h4>Pemilihan menu {{ now()->addDay()->translatedFormat('l, d F Y') }}</h4>
                                @if ($tomorrowSelectedMenu ?? null)
                                    <p>Menu terpilih: <strong>{{ $tomorrowSelectedMenu->name }}</strong><br>
                                    Dapat diubah sebelum pukul {{ $cutoffTime ?? '20:00 WITA' }}</p>
                                @else
                                    <p>Batas waktu pemilihan ditutup malam ini pukul {{ $cutoffTime ?? '20:00 WITA' }}</p>
                                @endif
                            </div>
                            <a href="{{ route('student.menu') }}" class="btn btn-primary btn-sm">
                                <span>{{ ($tomorrowSelectedMenu ?? null) ? 'Ubah Menu' : 'Pilih Menu' }}</span>
                                <span class="material-symbols-outlined" style="font-size: 16px;">{{ ($tomorrowSelectedMenu ?? null) ? 'edit' : 'arrow_forward' }}</span>
                            </a>
                        </div>
                    </article>
                </div>

                <div class="dashboard-right-col">
                    @php
                        $dashboardStudentAllergies = is_array($allergies ?? null)
                            ? $allergies
                            : ($student?->allergies?->pluck('name')->all() ?? []);
                        $normalizedDashboardAllergies = array_map(
                            static fn (string $name): string => mb_strtolower(trim($name)),
                            $dashboardStudentAllergies
                        );
                        $dashboardEval = $selectedMenuAllergyStatus ?? null;
                        $todayMenuAllergens = $selectedMenu?->allergens ?? collect();
                        $todayContainsAllergens = is_array($dashboardEval['contains_allergens'] ?? null)
                            ? $dashboardEval['contains_allergens']
                            : $todayMenuAllergens
                                ->filter(static fn ($allergen): bool => ($allergen->pivot?->type ?? 'contains') === 'contains')
                                ->pluck('name')
                                ->values()
                                ->all();
                        $todayFreeFromAllergens = is_array($dashboardEval['free_from_allergens'] ?? null)
                            ? $dashboardEval['free_from_allergens']
                            : $todayMenuAllergens
                                ->filter(static fn ($allergen): bool => ($allergen->pivot?->type ?? null) === 'free_from')
                                ->pluck('name')
                                ->values()
                                ->all();
                        $todayConflictAllergens = is_array($dashboardEval['conflict_allergens'] ?? null)
                            ? $dashboardEval['conflict_allergens']
                            : array_values(array_filter(
                                $todayContainsAllergens,
                                static fn (string $name): bool => in_array(mb_strtolower(trim($name)), $normalizedDashboardAllergies, true)
                            ));
                        $hasTodayAllergyConflict = $dashboardEval !== null
                            ? (bool) ($dashboardEval['has_allergy_conflict'] ?? false)
                            : (count($todayConflictAllergens) > 0);
                    @endphp
                    <article class="menu-today-card">
                        <div class="menu-today-img-wrap">
                            <img src="{{ $selectedMenu?->image_url ?: asset('assets/images/menu-empty.svg') }}" alt="{{ $selectedMenu?->name ?? 'Belum ada Menu Dipilih' }}" loading="lazy">
                            @if ($selectedMenu && $hasTodayAllergyConflict)
                                <span class="menu-img-warning-badge">
                                    <span class="material-symbols-outlined" style="font-size: 16px;">warning</span>
                                    <span>PERINGATAN ALERGI</span>
                                </span>
                            @endif
                            <span class="menu-img-badge">
                                <span class="material-symbols-outlined" style="font-size: 16px;">restaurant</span>
                                <span>MENU HARI INI</span>
                            </span>
                        </div>

                        <div class="menu-today-body {{ $selectedMenu ? '' : 'menu-today-body--empty' }}">
                            @if ($selectedMenu)
                                <h3 class="menu-today-title" id="todayMenuTitle">{{ $selectedMenu->name }}</h3>

                                <div class="menu-composition-chips">
                                    @foreach ($selectedMenu->items ?? [] as $component)
                                        <span class="comp-chip">{{ $component }}</span>
                                    @endforeach
                                </div>

                                @if (! empty($todayContainsAllergens) || ! empty($todayFreeFromAllergens))
                                    <div class="menu-allergen-tags" aria-label="Informasi Alergen Menu Hari Ini">
                                        @foreach ($todayContainsAllergens as $allergenName)
                                            @php
                                                $isStudentAllergic = in_array(mb_strtolower(trim($allergenName)), $normalizedDashboardAllergies, true);
                                            @endphp
                                            <span class="menu-allergen-pill {{ $isStudentAllergic ? 'conflict' : 'contains' }}">
                                                {{ $isStudentAllergic ? '⚠' : '!' }} Mengandung {{ $allergenName }}
                                            </span>
                                        @endforeach
                                        @foreach ($todayFreeFromAllergens as $allergenName)
                                            <span class="menu-allergen-pill free-from">✓ Bebas {{ $allergenName }}</span>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($selectedMenu && $hasTodayAllergyConflict)
                                    <div class="card-allergy-alert" role="alert">
                                        <span class="material-symbols-outlined">warning</span>
                                        <p>Peringatan Alergi: Menu ini mengandung <strong>{{ implode(', ', $todayConflictAllergens) }}</strong> sesuai profil alergi Anda.</p>
                                    </div>
                                @elseif ($selectedMenu && ! empty($dashboardStudentAllergies))
                                    <div class="card-allergy-safe">
                                        <span class="material-symbols-outlined">verified_user</span>
                                        <p>Aman untuk profil alergi Anda ({{ implode(', ', $dashboardStudentAllergies) }}).</p>
                                    </div>
                                @endif

                                @php
                                    $macros = $selectedMenu->macro_percentages ?? ['protein' => 35, 'carbs' => 45, 'fat' => 20];
                                @endphp

                                <div class="macro-bar-container">
                                    <div class="macro-bar-labels">
                                        <span>Protein {{ $macros['protein'] }}%</span>
                                        <span>Karbohidrat {{ $macros['carbs'] }}%</span>
                                        <span>Lemak Sehat {{ $macros['fat'] }}%</span>
                                    </div>
                                    <div class="macro-bar-track">
                                        <div class="macro-seg-protein" style="width: {{ $macros['protein'] }}%;"></div>
                                        <div class="macro-seg-carb" style="width: {{ $macros['carbs'] }}%;"></div>
                                        <div class="macro-seg-fat" style="width: {{ $macros['fat'] }}%;"></div>
                                    </div>
                                </div>

                                <div class="nutrition-grid-4">
                                    <div class="nutri-cell">
                                        <div class="nutri-val">{{ $selectedMenu->calories ?? 0 }}</div>
                                        <div class="nutri-lbl">Kkal</div>
                                    </div>
                                    <div class="nutri-cell">
                                        <div class="nutri-val">{{ $selectedMenu->protein ?? 0 }}g</div>
                                        <div class="nutri-lbl">Protein</div>
                                    </div>
                                    <div class="nutri-cell">
                                        <div class="nutri-val">{{ $selectedMenu->carbs ?? 0 }}g</div>
                                        <div class="nutri-lbl">Karbo</div>
                                    </div>
                                    <div class="nutri-cell">
                                        <div class="nutri-val">{{ (float) ($selectedMenu->fiber ?? 0) }}g</div>
                                        <div class="nutri-lbl">Serat</div>
                                    </div>
                                </div>
                            @else
                                <div class="menu-today-empty-state">
                                    <span class="material-symbols-outlined menu-today-empty-icon">restaurant_menu</span>
                                    <h3 class="menu-today-title menu-today-empty-title" id="todayMenuTitle">Belum ada Menu Dipilih</h3>
                                    <p class="menu-today-empty-desc">Anda belum memilih paket menu makan siang. Silakan pilih menu pada halaman Pilih Menu.</p>
                                </div>
                            @endif
                        </div>
                    </article>
                </div>
            </div>

            
            {{-- Section Statistik Analitik Siswa --}}
            <section class="dashboard-kpi-row">
                {{-- Kartu 1: Tingkat Kehadiran MBG --}}
                <div class="kpi-stat-card enhanced-kpi-card">
                    <div class="kpi-card-top">
                        <div class="kpi-icon-wrap attendance">
                            <span class="material-symbols-outlined">event_available</span>
                        </div>
                        <span class="kpi-top-badge badge-success">
                            <span class="kpi-badge-dot"></span>
                            <span>{{ $attendanceRate >= 100 ? 'Sempurna' : 'Baik' }}</span>
                        </span>
                    </div>

                    <div class="kpi-main-metric">
                        <div class="kpi-stat-info">
                            <h3>{{ $attendanceRate }}%</h3>
                            <p>Tingkat Kehadiran MBG</p>
                        </div>
                    </div>

                    <div class="kpi-progress-wrap">
                        <div class="kpi-progress-bar">
                            <div class="kpi-progress-fill attendance-fill" style="width: {{ $attendanceRate }}%;"></div>
                        </div>
                    </div>

                    <div class="kpi-meta-details">
                        <div class="kpi-detail-item">
                            <span class="detail-label">Total Diambil:</span>
                            <span class="detail-value">{{ $totalPickups }} Hari</span>
                        </div>
                        <div class="kpi-detail-item">
                            <span class="detail-label">Terlewat:</span>
                            <span class="detail-value">{{ $missedPickups }} Hari</span>
                        </div>
                    </div>
                </div>

                {{-- Kartu 2: Ulasan Menu Diserahkan --}}
                <div class="kpi-stat-card enhanced-kpi-card">
                    <div class="kpi-card-top">
                        <div class="kpi-icon-wrap review">
                            <span class="material-symbols-outlined">rate_review</span>
                        </div>
                        <span class="kpi-top-badge badge-info">
                            <span class="kpi-badge-dot info"></span>
                            <span>Aktif</span>
                        </span>
                    </div>

                    <div class="kpi-main-metric">
                        <div class="kpi-stat-info">
                            <h3>{{ $reviewCount !== null ? $reviewCount.' Kali' : '—' }}</h3>
                            <p>Ulasan Menu Diserahkan</p>
                        </div>
                    </div>

                    <div class="kpi-progress-wrap">
                        <div class="kpi-progress-bar">
                            <div class="kpi-progress-fill review-fill" style="width: {{ $reviewPercentage }}%;"></div>
                        </div>
                    </div>

                    <div class="kpi-meta-details">
                        <div class="kpi-detail-item">
                            <span class="detail-label">Sudah Diulas:</span>
                            <span class="detail-value">{{ $reviewCount !== null ? $reviewCount.' Menu' : '—' }}</span>
                        </div>
                        <div class="kpi-detail-item">
                            <span class="detail-label">Belum Diulas:</span>
                            <span class="detail-value">{{ $pendingReviewCount }} Menu</span>
                        </div>
                    </div>
                </div>

                {{-- Kartu 3: Rata-rata Kepuasan Rasa --}}
                <div class="kpi-stat-card enhanced-kpi-card">
                    <div class="kpi-card-top">
                        <div class="kpi-icon-wrap rating">
                            <span class="material-symbols-outlined">star</span>
                        </div>
                        <span class="kpi-top-badge badge-warning">
                            <span class="material-symbols-outlined" style="font-size: 14px; color: #F59E0B;">hotel_class</span>
                            <span>{{ $avgRating !== null ? 'Bintang '.$avgRating : 'Belum Ada Ulasan' }}</span>
                        </span>
                    </div>

                    <div class="kpi-main-metric">
                        <div class="kpi-stat-info">
                            <h3>{{ $avgRating !== null ? $avgRating.' ' : '— ' }}<span class="kpi-sub-scale">/ 5.0</span></h3>
                            <p>Rata-rata Kepuasan Rasa</p>
                        </div>
                    </div>

                    <div class="kpi-progress-wrap">
                        <div class="kpi-progress-bar">
                            <div class="kpi-progress-fill rating-fill" style="width: {{ $ratingPercentage }}%;"></div>
                        </div>
                    </div>

                    <div class="kpi-meta-details">
                        <div class="kpi-detail-item">
                            <span class="detail-label">Penilaian Rasa:</span>
                            <span class="detail-value">Sangat Enak</span>
                        </div>
                        <div class="kpi-detail-item">
                            <span class="detail-label">Kesesuaian Porsi:</span>
                            <span class="detail-value">Pas & Cukup</span>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <div class="student-modal-backdrop" id="reviewModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="student-modal-card">
            <div class="student-modal-header">
                <h3 id="modalTitle">Ulasan Makanan</h3>
                <button type="button" class="modal-close-btn" id="modalCloseBtn" aria-label="Tutup Modal">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <div class="student-modal-body">
                <h4 id="modalMenuTitle" style="font-size: 16px; font-weight: 700; color: #0B1C30; margin-bottom: 8px;">Menu Hari Ini</h4>
                <p style="font-size: 13px; color: #62748E; margin-bottom: 16px;">Berikan rating bintang dan ulasan rasa untuk penyedia dapur SPPG:</p>

                <div class="star-rating-interactive">
                    <button type="button" class="star-rate-btn" data-value="1" title="Sangat Kurang">
                        <span class="material-symbols-outlined">star</span>
                    </button>
                    <button type="button" class="star-rate-btn" data-value="2" title="Kurang">
                        <span class="material-symbols-outlined">star</span>
                    </button>
                    <button type="button" class="star-rate-btn" data-value="3" title="Cukup">
                        <span class="material-symbols-outlined">star</span>
                    </button>
                    <button type="button" class="star-rate-btn" data-value="4" title="Enak">
                        <span class="material-symbols-outlined">star</span>
                    </button>
                    <button type="button" class="star-rate-btn active" data-value="5" title="Sangat Enak">
                        <span class="material-symbols-outlined">star</span>
                    </button>
                </div>

                <div class="form-group-medical">
                    <label for="modalReviewText" style="font-size: 13px; font-weight: 700; color: #0B1C30; display: block; margin-bottom: 6px;">Komentar / Ulasan Anda:</label>
                    <textarea id="modalReviewText" class="form-textarea" rows="4" placeholder="Tuliskan pendapat Anda tentang rasa, kebersihan, porsi makanan..."></textarea>
                </div>
            </div>

            <div class="student-modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" id="cancelReviewBtn">Batal</button>
                <button type="button" class="btn btn-primary btn-sm" id="submitReviewBtn">Simpan Ulasan</button>
            </div>
        </div>
    </div>

    <footer class="main-footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; 2026 SIM-MBG � Sistem Informasi Manajemen Makan Bergizi Gratis.</p>
                <p>Kementerian Pendidikan & Badan Gizi Nasional</p>
            </div>
        </div>
    </footer>

    
    <script src="{{ asset('js/main.js') }}"></script>
    <script src="{{ asset('js/pages/siswa.js') }}?v={{ filemtime(public_path('js/pages/siswa.js')) }}"></script>
</body>
</html>