<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Manajemen Sekolah — SIM-MBG Admin</title>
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
    <link rel="stylesheet" href="{{ asset('css/pages/admin.css') }}?v={{ filemtime(public_path('css/pages/admin.css')) }}">
</head>
<body class="admin-body" id="adminSchoolsPage">
    
    <div class="ambient-decorations" aria-hidden="true">
        <div class="ambient-ellipse-secondary"></div>
        <div class="ambient-ellipse-accent"></div>
    </div>

    
    <header class="main-header">
        <div class="container nav-container">
            <a href="{{ route('admin.dashboard') }}" class="admin-navbar-brand" aria-label="SIM-MBG Admin Dashboard">
                <img src="{{ asset('assets/icons/logo.svg') }}" alt="Logo SIM-MBG" width="52" height="48">
                <span class="admin-brand-title">SIM-MBG</span>
            </a>

            <!-- Navigasi Utama -->
            <nav class="nav-links" id="adminMainNav">
                <ul class="admin-nav-menu">
                    <li><a href="{{ route('admin.dashboard') }}" class="admin-nav-btn">Dashboard</a></li>
                    <li><a href="{{ route('admin.students') }}" class="admin-nav-btn">Siswa</a></li>
                    <li><a href="{{ route('admin.schools') }}" class="admin-nav-btn active">Sekolah</a></li>
                    <li><a href="{{ route('admin.sppg') }}" class="admin-nav-btn">SPPG</a></li>
                    <li><a href="{{ route('admin.users') }}" class="admin-nav-btn">Pengguna</a></li>
                </ul>
            </nav>

            <!-- Profil Admin Ringkas & Logout -->
            <div class="nav-actions">
                <div class="admin-user-chip">
                    <div class="admin-user-avatar">{{ strtoupper(substr(auth()->user()->full_name ?? auth()->user()->username ?? 'A', 0, 1)) }}</div>
                    <div class="admin-user-meta">
                        <span class="admin-user-name admin-display-name">{{ auth()->user()->full_name ?? auth()->user()->username ?? 'Administrator' }}</span>
                        <span class="admin-user-role">{{ ucfirst(auth()->user()->role ?? 'Administrator') }}</span>
                    </div>
                </div>

                <a href="{{ route('landing') }}" class="btn btn-secondary btn-sm" title="Beranda">
                    <span class="material-symbols-outlined" style="font-size: 18px;">home</span>
                </a>
                <form action="{{ route('logout') }}" method="POST" style="display: contents;">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm" id="adminLogoutBtn" title="Keluar dari Admin Panel">
                        <span class="material-symbols-outlined" style="font-size: 18px;">logout</span>
                    </button>
                </form>

                
                <button type="button" class="mobile-nav-toggle" aria-controls="adminMainNav" aria-expanded="false" aria-label="Buka Menu Navigasi">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </header>

    
    <main class="admin-main-content">
        <div class="admin-container">
            
            <section class="admin-page-header">
                <div class="admin-page-title-group">
                    <h1>Manajemen Data Sekolah</h1>
                    <div class="admin-page-subtitle">
                        Kelola sekolah binaan, pantau relasi alokasi sentra SPPG, dan status operasional distribusi.
                    </div>
                </div>
                <div class="toolbar-actions">
                    <button type="button" class="btn btn-primary" id="btnAddSchool">
                        <span class="material-symbols-outlined" style="font-size: 20px;">add</span>
                        <span>Tambah Sekolah</span>
                    </button>
                </div>
            </section>

            @if(session('success'))
                <div style="background-color: #ECFDF5; border-left: 4px solid #10B981; color: #065F46; padding: 14px 18px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 8px; box-shadow: var(--shadow-sm);">
                    <span class="material-symbols-outlined" style="font-size: 20px; color: #10B981;">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div style="background-color: #FEF2F2; border-left: 4px solid #EF4444; color: #991B1B; padding: 14px 18px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 8px; box-shadow: var(--shadow-sm);">
                    <span class="material-symbols-outlined" style="font-size: 20px; color: #EF4444;">error</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            
            <section class="kpi-grid-3" style="grid-template-columns: repeat(2, 1fr);" aria-label="Ringkasan Sekolah">
                <article class="kpi-card">
                    <div class="kpi-top">
                        <div class="kpi-squircle">
                            <span class="material-symbols-outlined">domain</span>
                        </div>
                        <div class="kpi-meta">
                            <span class="kpi-label">Total Sekolah Terdata</span>
                            <div class="kpi-value" id="kpiTotalSekolahPage">{{ number_format($recap['total'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <div class="kpi-divider"></div>
                    <div class="kpi-footer">
                        <span class="kpi-footer-text">Meliputi jenjang SD, SMP, dan SMA</span>
                    </div>
                </article>

                <article class="kpi-card">
                    <div class="kpi-top">
                        <div class="kpi-squircle">
                            <span class="material-symbols-outlined">verified</span>
                        </div>
                        <div class="kpi-meta">
                            <span class="kpi-label">Sekolah Aktif Terlayani</span>
                            <div class="kpi-value" id="kpiSekolahAktif">{{ number_format($recap['active'], 0, ',', '.') }} Terlayani</div>
                        </div>
                    </div>
                    <div class="kpi-divider"></div>
                    <div class="kpi-footer">
                        <span class="kpi-badge kpi-badge-up">&uarr; Terkoneksi</span>
                        <span class="kpi-footer-text">ke Sentra SPPG</span>
                    </div>
                </article>
            </section>

            
            <section class="admin-card">
                
                <div class="admin-toolbar">
                    <div class="toolbar-filters">
                        
                        <div class="search-box">
                            <span class="material-symbols-outlined search-icon">search</span>
                            <input
                                type="text"
                                class="search-input"
                                id="schoolSearchInput"
                                value="{{ $search ?? '' }}"
                                placeholder="Cari nama sekolah, NPSN, atau alamat..."
                            >
                        </div>

                        
                        <select class="filter-select" id="schoolRegencyFilter" aria-label="Filter berdasarkan Wilayah">
                            <option value="">Semua Wilayah</option>
                            @foreach($regencies as $regency)
                                <option value="{{ $regency }}" {{ ($regencyFilter ?? '') === $regency ? 'selected' : '' }}>
                                    {{ $regency }}
                                </option>
                            @endforeach
                        </select>

                        
                        <select class="filter-select" id="schoolStatusFilter" aria-label="Filter berdasarkan Status">
                            <option value="">Semua Status</option>
                            <option value="active" {{ ($statusFilter ?? '') === 'active' ? 'selected' : '' }}>Aktif</option>
                            <option value="pending" {{ ($statusFilter ?? '') === 'pending' ? 'selected' : '' }}>Proses Verifikasi</option>
                            <option value="inactive" {{ ($statusFilter ?? '') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                </div>

                
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th class="col-no">NO</th>
                                <th>NAMA SEKOLAH</th>
                                <th>KABUPATEN-KOTA</th>
                                <th>SISWA &amp; KELAS</th>
                                <th>SPPG MITRA</th>
                                <th>STATUS</th>
                                <th class="col-actions">AKSI</th>
                            </tr>
                        </thead>
                        <tbody id="schoolsTableBody">
                            @forelse($schools as $sch)
                                @php
                                    $statusClass = match ($sch->status) {
                                        'active' => 'badge-status-active',
                                        'pending' => 'badge-status-process',
                                        default => 'badge-status-inactive',
                                    };
                                    $statusLabel = match ($sch->status) {
                                        'active' => 'Aktif',
                                        'pending' => 'Proses',
                                        default => 'Nonaktif',
                                    };
                                @endphp
                                <tr data-school-id="{{ $sch->id }}">
                                    <td class="col-no">{{ $schools->firstItem() + $loop->index }}</td>
                                    <td>
                                        <div class="cell-title">{{ $sch->name }}</div>
                                        <div class="cell-sub">{{ $sch->education_level }} &bull; NPSN: {{ $sch->npsn }} &bull; {{ $sch->address ?? '-' }}</div>
                                    </td>
                                    <td>
                                        <strong>{{ $sch->city }}</strong>
                                        <div class="cell-sub">Kec. {{ $sch->district }}</div>
                                    </td>
                                    <td>
                                        <div class="school-badges-stack">
                                            <span class="badge badge-primary">{{ number_format($sch->students_count, 0, ',', '.') }} Siswa</span>
                                            <span class="badge badge-secondary school-classes-badge" data-school-classes-count="{{ $sch->id }}">{{ number_format($sch->classes_count ?? 0, 0, ',', '.') }} Kelas</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="cell-title" style="font-size: 13px;">{{ $sch->sppgUnit?->name ?? 'Belum Ditugaskan' }}</div>
                                    </td>
                                    <td><span class="badge-status {{ $statusClass }}">{{ $statusLabel }}</span></td>
                                    <td class="col-actions">
                                        <div class="btn-action-group">
                                            <button type="button" class="btn-icon-action" data-classes-id="{{ $sch->id }}" data-school-name="{{ $sch->name }}" title="Kelola Kelas">
                                                <span class="material-symbols-outlined" style="font-size: 18px;">meeting_room</span>
                                            </button>
                                            <button type="button" class="btn-icon-action" data-edit-id="{{ $sch->id }}" title="Edit Sekolah">
                                                <span class="material-symbols-outlined" style="font-size: 18px;">edit</span>
                                            </button>
                                            <button type="button" class="btn-icon-action delete" data-delete-id="{{ $sch->id }}" data-school-name="{{ $sch->name }}" data-school-npsn="{{ $sch->npsn }}" title="Hapus Sekolah">
                                                <span class="material-symbols-outlined" style="font-size: 18px;">delete</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 40px; color: var(--color-muted);">
                                        <span class="material-symbols-outlined" style="font-size: 36px; display: block; margin-bottom: 8px;">domain_disabled</span>
                                        Tidak ada data sekolah yang cocok.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                
                <div class="admin-pagination">
                    <div class="pagination-info" id="schoolPaginationInfo">
                        Menampilkan {{ $schools->firstItem() ?? 0 }}–{{ $schools->lastItem() ?? 0 }} dari {{ $schools->total() }} sekolah
                    </div>
                    <div class="pagination-controls" id="schoolPaginationControls" data-current-page="{{ $schools->currentPage() }}" data-last-page="{{ $schools->lastPage() }}">
                        <button type="button" class="btn-page" {{ $schools->onFirstPage() ? 'disabled' : '' }} id="btnPrevPage">
                            <span class="material-symbols-outlined" style="font-size: 18px;">chevron_left</span>
                        </button>
                        @for($p = 1; $p <= $schools->lastPage(); $p++)
                            <button type="button" class="btn-page {{ $p === $schools->currentPage() ? 'active' : '' }}" data-page="{{ $p }}">{{ $p }}</button>
                        @endfor
                        <button type="button" class="btn-page" {{ !$schools->hasMorePages() ? 'disabled' : '' }} id="btnNextPage">
                            <span class="material-symbols-outlined" style="font-size: 18px;">chevron_right</span>
                        </button>
                    </div>
                </div>
            </section>
        </div>
    </main>

    
    <div class="admin-modal-overlay" id="modalSchool" role="dialog" aria-modal="true" aria-labelledby="modalSchoolTitle">
        <div class="admin-modal">
            <div class="admin-modal-header">
                <h3 class="admin-modal-title" id="modalSchoolTitle">Tambah Sekolah Mitra</h3>
                <button type="button" class="btn-close-modal" onclick="closeModal('modalSchool')" aria-label="Tutup Modal">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <form id="schoolForm" method="POST" action="{{ route('admin.schools.store') }}">
                @csrf
                <input type="hidden" id="schoolFormId" name="school_id">
                <div class="admin-modal-body">
                    <div class="form-grid-2">
                        <div class="admin-form-group">
                            <label for="schoolFormNpsn" class="admin-form-label">NPSN <span class="required">*</span></label>
                            <input type="text" id="schoolFormNpsn" name="npsn" class="admin-form-input" placeholder="Contoh: 50103120" required maxlength="12">
                            <span class="admin-form-help">Nomor Pokok Sekolah Nasional (8-12 digit)</span>
                        </div>
                        <div class="admin-form-group">
                            <label for="schoolFormName" class="admin-form-label">Nama Sekolah <span class="required">*</span></label>
                            <input type="text" id="schoolFormName" name="name" class="admin-form-input" placeholder="Contoh: SMA Negeri 1 Denpasar" required>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="admin-form-group">
                            <label for="schoolFormLevel" class="admin-form-label">Jenjang Pendidikan <span class="required">*</span></label>
                            <select id="schoolFormLevel" name="education_level" class="admin-form-select" required>
                                <option value="" disabled selected>Pilih Jenjang</option>
                                <option value="SD">SD</option>
                                <option value="SMP">SMP</option>
                                <option value="SMA">SMA</option>
                            </select>
                        </div>
                        <div class="admin-form-group">
                            <label for="schoolFormDistrict" class="admin-form-label">Kecamatan <span class="required">*</span></label>
                            <input type="text" id="schoolFormDistrict" name="district" class="admin-form-input" placeholder="Contoh: Denpasar Barat" required>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="admin-form-group">
                            <label for="schoolFormRegency" class="admin-form-label">Kabupaten / Kota <span class="required">*</span></label>
                            @php
                                $defaultCities = [
                                    'Kota Denpasar',
                                    'Kab. Badung',
                                    'Kab. Bangli',
                                    'Kab. Buleleng',
                                    'Kab. Gianyar',
                                    'Kab. Jembrana',
                                    'Kab. Karangasem',
                                    'Kab. Klungkung',
                                    'Kab. Tabanan',
                                ];
                                $allCityOptions = collect($defaultCities)->merge($regencies)->unique()->values();
                            @endphp
                            <select id="schoolFormRegency" name="city" class="admin-form-select" required>
                                <option value="" disabled selected>Pilih Kabupaten/Kota</option>
                                @foreach($allCityOptions as $cityOption)
                                    <option value="{{ $cityOption }}">{{ $cityOption }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="admin-form-group">
                            <label for="schoolFormSppg" class="admin-form-label">Sentra SPPG Mitra <span class="required">*</span></label>
                            <select id="schoolFormSppg" name="sppg_id" class="admin-form-select" required>
                                <option value="" disabled selected>Pilih SPPG Mitra</option>
                                @foreach($sppgUnits as $sppg)
                                    <option value="{{ $sppg->id }}">{{ $sppg->name }} ({{ $sppg->region }})</option>
                                @endforeach
                            </select>
                            <span class="admin-form-help">Sentra penyedia porsi gizi harian</span>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="admin-form-group">
                            <label for="schoolFormPic" class="admin-form-label">Penanggung Jawab Sekolah</label>
                            <input type="text" id="schoolFormPic" name="pic_name" class="admin-form-input" placeholder="Contoh: I Nyoman Sukra">
                        </div>
                        <div class="admin-form-group">
                            <label for="schoolFormStatus" class="admin-form-label">Status Operasional <span class="required">*</span></label>
                            <select id="schoolFormStatus" name="status" class="admin-form-select" required>
                                <option value="active">Aktif</option>
                                <option value="pending">Proses Verifikasi</option>
                                <option value="inactive">Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <div class="admin-form-group">
                        <label for="schoolFormAddress" class="admin-form-label">Alamat Lengkap Sekolah <span class="required">*</span></label>
                        <input type="text" id="schoolFormAddress" name="address" class="admin-form-input" placeholder="Contoh: Jl. Kamboja No. 4, Denpasar" required>
                    </div>
                </div>
                <div class="admin-modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('modalSchool')">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <span class="material-symbols-outlined" style="font-size: 18px;">save</span>
                        <span>Simpan Sekolah</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    
    <div class="admin-modal-overlay" id="modalDeleteSchool" role="dialog" aria-modal="true" aria-labelledby="modalDeleteSchoolTitle">
        <div class="admin-modal" style="max-width: 440px;">
            <div class="admin-modal-header">
                <h3 class="admin-modal-title" id="modalDeleteSchoolTitle">Konfirmasi Hapus Sekolah</h3>
                <button type="button" class="btn-close-modal" onclick="closeModal('modalDeleteSchool')" aria-label="Tutup">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <div class="admin-modal-body" style="text-align: center; padding: 24px;">
                <span class="material-symbols-outlined" style="color: var(--color-danger); font-size: 48px; margin-bottom: 12px;">warning</span>
                <p style="font-size: 15px; font-weight: 700; color: var(--color-heading); margin-bottom: 6px;">Apakah Anda yakin ingin menghapus sekolah ini?</p>
                <p style="font-size: 13px; color: var(--color-muted); margin-bottom: 0;" id="deleteSchoolName">-</p>
                <p style="font-size: 12px; color: var(--color-danger); margin-top: 10px;">Data siswa yang tertaut dengan sekolah ini perlu dialihkan.</p>
            </div>
            <div class="admin-modal-footer" style="justify-content: center;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('modalDeleteSchool')">Batal</button>
                <button type="button" class="btn btn-primary btn-sm" style="background-color: var(--color-danger); border-color: var(--color-danger);" id="btnConfirmDeleteSchool">
                    <span class="material-symbols-outlined" style="font-size: 18px;">delete</span>
                    <span>Ya, Hapus</span>
                </button>
            </div>
        </div>
    </div>

    <div class="admin-modal-overlay" id="modalSchoolClasses" role="dialog" aria-modal="true" aria-labelledby="modalSchoolClassesTitle">
        <div class="admin-modal" style="max-width: 540px;">
            <div class="admin-modal-header">
                <h3 class="admin-modal-title" id="modalSchoolClassesTitle">Kelola Kelas Sekolah</h3>
                <button type="button" class="btn-close-modal" onclick="closeModal('modalSchoolClasses')" aria-label="Tutup">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <div class="admin-modal-body">
                <p class="school-classes-subtitle" id="schoolClassesSubtitle">-</p>
                <form id="schoolClassForm" class="school-class-add-form" novalidate>
                    <input type="text" id="schoolClassNameInput" class="form-control" maxlength="50" required placeholder="Nama kelas baru (contoh: X IPA 2)" aria-label="Nama Kelas Baru">
                    <button type="submit" class="btn btn-primary btn-sm" id="btnAddSchoolClass">
                        <span class="material-symbols-outlined" style="font-size: 18px;">add</span>
                        <span>Tambah</span>
                    </button>
                </form>
                <ul class="school-classes-list" id="schoolClassesList"></ul>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('modalSchoolClasses')">Tutup</button>
            </div>
        </div>
    </div>

    
<footer class="main-footer">
    <div class="admin-container">
        <div class="admin-footer-content">
            <div>
                © {{ date('Y') }} SIM-MBG — Sistem Informasi
                Manajemen Makan Bergizi Gratis.
            </div>

            <div>
                Kementerian Pendidikan &amp; Badan Gizi Nasional
            </div>
        </div>
    </div>
</footer>

    
    <script src="{{ asset('js/pages/admin.js') }}?v={{ filemtime(public_path('js/pages/admin.js')) }}"></script>
</body>
</html>
