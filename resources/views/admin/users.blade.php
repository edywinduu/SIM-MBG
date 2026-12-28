<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Manajemen Pengguna — SIM-MBG Admin</title>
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
    <link rel="stylesheet" href="{{ asset('css/pages/admin.css') }}">
</head>
<body class="admin-body" id="adminUsersPage">
    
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
                    <li><a href="{{ route('admin.schools') }}" class="admin-nav-btn">Sekolah</a></li>
                    <li><a href="{{ route('admin.sppg') }}" class="admin-nav-btn">SPPG</a></li>
                    <li><a href="{{ route('admin.users') }}" class="admin-nav-btn active">Pengguna</a></li>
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
                    <h1>Manajemen Pengguna &amp; Hak Akses</h1>
                    <div class="admin-page-subtitle">
                        Kelola akun multi-peran (Admin, Petugas SPPG, Siswa), status verifikasi, dan instansi naungan.
                    </div>
                </div>
                <div class="toolbar-actions">
                    <button type="button" class="btn btn-primary" id="btnAddUser">
                        <span class="material-symbols-outlined" style="font-size: 20px;">add</span>
                        <span>Tambah Pengguna</span>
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

            
            <section class="kpi-grid" aria-label="Ringkasan Akun Pengguna">
                <article class="kpi-card">
                    <div class="kpi-top">
                        <div class="kpi-squircle">
                            <span class="material-symbols-outlined">manage_accounts</span>
                        </div>
                        <div class="kpi-meta">
                            <span class="kpi-label">Total Akun Terdaftar</span>
                            <div class="kpi-value" id="kpiTotalUsersPage">{{ number_format($recap['total'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <div class="kpi-divider"></div>
                    <div class="kpi-footer">
                        <span class="kpi-footer-text">Semua peran terdaftar</span>
                    </div>
                </article>

                <article class="kpi-card">
                    <div class="kpi-top">
                        <div class="kpi-squircle">
                            <span class="material-symbols-outlined">shield_person</span>
                        </div>
                        <div class="kpi-meta">
                            <span class="kpi-label">Administrator</span>
                            <div class="kpi-value" id="kpiUserAdmin">{{ number_format($recap['admin'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <div class="kpi-divider"></div>
                    <div class="kpi-footer">
                        <span class="kpi-badge kpi-badge-info">Akses Penuh</span>
                    </div>
                </article>

                <article class="kpi-card">
                    <div class="kpi-top">
                        <div class="kpi-squircle">
                            <span class="material-symbols-outlined">badge</span>
                        </div>
                        <div class="kpi-meta">
                            <span class="kpi-label">Petugas Sentra SPPG</span>
                            <div class="kpi-value" id="kpiUserSppg">{{ number_format($recap['sppg'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <div class="kpi-divider"></div>
                    <div class="kpi-footer">
                        <span class="kpi-badge kpi-badge-up">Operator Distribusi</span>
                    </div>
                </article>

                <article class="kpi-card">
                    <div class="kpi-top">
                        <div class="kpi-squircle">
                            <span class="material-symbols-outlined">school</span>
                        </div>
                        <div class="kpi-meta">
                            <span class="kpi-label">Akun Siswa</span>
                            <div class="kpi-value" id="kpiUserSiswa">{{ number_format($recap['student'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <div class="kpi-divider"></div>
                    <div class="kpi-footer">
                        <span class="kpi-badge kpi-badge-up">Penerima Manfaat</span>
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
                                id="userSearchInput"
                                value="{{ $search ?? '' }}"
                                placeholder="Cari nama, username, email, instansi..."
                            >
                        </div>

                        
                        <select class="filter-select" id="userRoleFilter" aria-label="Filter berdasarkan Role">
                            <option value="">Semua Peran</option>
                            <option value="admin" {{ ($roleFilter ?? '') === 'admin' ? 'selected' : '' }}>Administrator</option>
                            <option value="sppg" {{ ($roleFilter ?? '') === 'sppg' ? 'selected' : '' }}>Petugas SPPG</option>
                            <option value="student" {{ ($roleFilter ?? '') === 'student' ? 'selected' : '' }}>Siswa</option>
                        </select>

                        
                        <select class="filter-select" id="userStatusFilter" aria-label="Filter berdasarkan Status">
                            <option value="">Semua Status</option>
                            <option value="active" {{ ($statusFilter ?? '') === 'active' ? 'selected' : '' }}>Aktif</option>
                            <option value="inactive" {{ ($statusFilter ?? '') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                </div>

                
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th class="col-no">NO</th>
                                <th>NAMA LENGKAP &amp; EMAIL</th>
                                <th>USERNAME</th>
                                <th>ROLE</th>
                                <th>INSTANSI / SEKOLAH</th>
                                <th>STATUS</th>
                                <th class="col-actions">AKSI</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody">
                            @forelse($users as $u)
                                @php
                                    $isActive = $u->status === 'active';
                                    $roleBadgeClass = match ($u->role) {
                                        'admin' => 'badge-role-admin',
                                        'sppg' => 'badge-role-sppg',
                                        default => 'badge-role-siswa',
                                    };
                                    $roleLabel = match ($u->role) {
                                        'admin' => 'Admin',
                                        'sppg' => 'Petugas SPPG',
                                        default => 'Siswa',
                                    };
                                    $isSelf = $u->id === auth()->id();
                                @endphp
                                <tr data-user-id="{{ $u->id }}">
                                    <td class="col-no">{{ $users->firstItem() + $loop->index }}</td>
                                    <td>
                                        <div class="cell-title">{{ $u->full_name }}</div>
                                        <div class="cell-sub">{{ $u->email }}</div>
                                    </td>
                                    <td><span style="font-family: monospace; font-weight: 700;">{{ '@' . $u->username }}</span></td>
                                    <td><span class="badge {{ $roleBadgeClass }}">{{ $roleLabel }}</span></td>
                                    <td>{{ $u->institution ?: '-' }}</td>
                                    <td>
                                        <span class="badge-status {{ $isActive ? 'badge-status-active' : 'badge-status-inactive' }}">
                                            {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="col-actions">
                                        <div class="btn-action-group">
                                            <button type="button" class="btn-icon-action" data-edit-id="{{ $u->id }}" title="Edit Pengguna">
                                                <span class="material-symbols-outlined" style="font-size: 18px;">edit</span>
                                            </button>
                                            <button type="button" class="btn-icon-action delete" data-delete-id="{{ $u->id }}" data-user-name="{{ $u->full_name }}" data-username="{{ $u->username }}" title="{{ $isSelf ? 'Akun sedang aktif digunakan' : 'Hapus Pengguna' }}" {{ $isSelf ? 'disabled' : '' }}>
                                                <span class="material-symbols-outlined" style="font-size: 18px;">delete</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 40px; color: var(--color-muted);">
                                        <span class="material-symbols-outlined" style="font-size: 36px; display: block; margin-bottom: 8px;">person_off</span>
                                        Tidak ada data pengguna yang cocok.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                
                <div class="admin-pagination">
                    <div class="pagination-info" id="userPaginationInfo">
                        Menampilkan {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} dari {{ $users->total() }} pengguna
                    </div>
                    <div class="pagination-controls" id="userPaginationControls" data-current-page="{{ $users->currentPage() }}" data-last-page="{{ $users->lastPage() }}">
                        <button type="button" class="btn-page" {{ $users->onFirstPage() ? 'disabled' : '' }} id="btnPrevPage">
                            <span class="material-symbols-outlined" style="font-size: 18px;">chevron_left</span>
                        </button>
                        @for($p = 1; $p <= $users->lastPage(); $p++)
                            <button type="button" class="btn-page {{ $p === $users->currentPage() ? 'active' : '' }}" data-page="{{ $p }}">{{ $p }}</button>
                        @endfor
                        <button type="button" class="btn-page" {{ !$users->hasMorePages() ? 'disabled' : '' }} id="btnNextPage">
                            <span class="material-symbols-outlined" style="font-size: 18px;">chevron_right</span>
                        </button>
                    </div>
                </div>
            </section>
        </div>
    </main>

    
    <div class="admin-modal-overlay" id="modalUser" role="dialog" aria-modal="true" aria-labelledby="modalUserTitle">
        <div class="admin-modal">
            <div class="admin-modal-header">
                <h3 class="admin-modal-title" id="modalUserTitle">Tambah Pengguna Baru</h3>
                <button type="button" class="btn-close-modal" onclick="closeModal('modalUser')" aria-label="Tutup Modal">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <form id="userForm" method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <input type="hidden" id="userFormId" name="user_id">
                <div class="admin-modal-body">
                    <div class="form-grid-2">
                        <div class="admin-form-group">
                            <label for="userFormName" class="admin-form-label">Nama Lengkap <span class="required">*</span></label>
                            <input type="text" id="userFormName" name="full_name" class="admin-form-input" placeholder="Contoh: I Putu Widiatmika" required maxlength="100">
                        </div>
                        <div class="admin-form-group">
                            <label for="userFormUsername" class="admin-form-label">Username <span class="required">*</span></label>
                            <input type="text" id="userFormUsername" name="username" class="admin-form-input" placeholder="Contoh: putu_admin" required maxlength="50">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="admin-form-group">
                            <label for="userFormEmail" class="admin-form-label">Alamat Email <span class="required">*</span></label>
                            <input type="email" id="userFormEmail" name="email" class="admin-form-input" placeholder="Contoh: putu@mbg.go.id" required maxlength="100">
                        </div>
                        <div class="admin-form-group">
                            <label for="userFormRole" class="admin-form-label">Peran (Role) <span class="required">*</span></label>
                            <select id="userFormRole" name="role" class="admin-form-select" required>
                                <option value="" disabled selected>Pilih Peran</option>
                                <option value="admin">Administrator</option>
                                <option value="sppg">Petugas SPPG</option>
                                <option value="student">Siswa</option>
                            </select>
                        </div>
                    </div>

                    <div class="admin-form-group">
                        <label for="userFormInstitution" class="admin-form-label">Instansi / Unit Kerja / Sekolah</label>
                        <input type="text" id="userFormInstitution" name="institution" class="admin-form-input" placeholder="Contoh: Dinas Pendidikan Bali / SMA Negeri 1 Denpasar" maxlength="150">
                    </div>

                    <div class="form-grid-2">
                        <div class="admin-form-group">
                            <label for="userFormStatus" class="admin-form-label">Status Akun <span class="required">*</span></label>
                            <select id="userFormStatus" name="status" class="admin-form-select" required>
                                <option value="active">Aktif</option>
                                <option value="inactive">Nonaktif</option>
                            </select>
                        </div>
                        <div class="admin-form-group">
                            <label for="userFormPassword" class="admin-form-label">Kata Sandi</label>
                            <input type="password" id="userFormPassword" name="password" class="admin-form-input" placeholder="Minimal 6 karakter" minlength="6" maxlength="100" autocomplete="new-password">
                            <span class="admin-form-help" id="userFormPasswordHelp">Kosongkan untuk sandi bawaan (password123) saat tambah akun.</span>
                        </div>
                    </div>
                </div>
                <div class="admin-modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('modalUser')">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <span class="material-symbols-outlined" style="font-size: 18px;">save</span>
                        <span>Simpan Pengguna</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    
    <div class="admin-modal-overlay" id="modalDeleteUser" role="dialog" aria-modal="true" aria-labelledby="modalDeleteUserTitle">
        <div class="admin-modal" style="max-width: 440px;">
            <div class="admin-modal-header">
                <h3 class="admin-modal-title" id="modalDeleteUserTitle">Konfirmasi Hapus Pengguna</h3>
                <button type="button" class="btn-close-modal" onclick="closeModal('modalDeleteUser')" aria-label="Tutup">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <div class="admin-modal-body" style="text-align: center; padding: 24px;">
                <span class="material-symbols-outlined" style="color: var(--color-danger); font-size: 48px; margin-bottom: 12px;">warning</span>
                <p style="font-size: 15px; font-weight: 700; color: var(--color-heading); margin-bottom: 6px;">Apakah Anda yakin ingin menghapus akun ini?</p>
                <p style="font-size: 13px; color: var(--color-muted); margin-bottom: 0;" id="deleteUserName">-</p>
                <p style="font-size: 12px; color: var(--color-danger); margin-top: 10px;">Pengguna tidak akan lagi dapat masuk ke sistem.</p>
            </div>
            <div class="admin-modal-footer" style="justify-content: center;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('modalDeleteUser')">Batal</button>
                <button type="button" class="btn btn-primary btn-sm" style="background-color: var(--color-danger); border-color: var(--color-danger);" id="btnConfirmDeleteUser">
                    <span class="material-symbols-outlined" style="font-size: 18px;">delete</span>
                    <span>Ya, Hapus</span>
                </button>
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

    
    <script src="{{ asset('js/pages/admin.js') }}"></script>
</body>
</html>
