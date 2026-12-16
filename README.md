# SIM-MBG (Sistem Informasi Manajemen Makan Bergizi Gratis)

Aplikasi web berbasis **Laravel 13 (PHP 8.5)** untuk pengelolaan distribusi, pemilihan menu harian, pemantauan alergi siswa, dan evaluasi program **Makan Bergizi Gratis (MBG)** yang menghubungkan **Siswa**, **Satuan Pelayanan Pemenuhan Gizi (SPPG)**, dan **Administrator**. Aplikasi dikonfigurasi untuk bahasa Indonesia (`id`) dengan zona waktu **WITA (`Asia/Makassar`)**.

---

## Fitur Utama Berdasarkan Peran

### 1. Publik & Autentikasi
- **Landing Page (`/`)**: Informasi program MBG, alur pemesanan 3 langkah, dan katalog paket menu bergizi yang dimuat dinamis dari database.
- **Autentikasi Terpadu (`/login`, `/logout`)**: Mendukung login menggunakan `username`, `email`, atau `NISN` siswa, dukungan *Remember Me*, validasi status akun aktif, serta pengalihan otomatis (*single gateway redirect* `/dashboard`) sesuai peran pengguna.
- **Mode Demo Cepat (`/demo`)**: Akses masuk satu klik tanpa kata sandi untuk langsung mencoba antarmuka peran **Siswa**, **Petugas SPPG**, maupun **Administrator**.
- **Registrasi Siswa (`/register`)**: Antarmuka formulir pendaftaran siswa *(catatan: endpoint penyimpanan registrasi backend Laravel masih dalam tahap integrasi)*.

### 2. Siswa (`/student/*`)
Dilindungi middleware `auth` dan `role:student,siswa`:
- **Dashboard Siswa (`/student/dashboard`)**: Ringkasan jadwal distribusi makan siang hari ini, klaim pengambilan makanan (`POST /student/pickup/claim`), detail gizi menu hari ini, pengumuman SPPG, dan hitung mundur batas waktu (*cut-off*).
- **Pilih Menu (`/student/menu`)**: Pemilihan dan pembatalan paket menu harian (`POST /student/menu/select`, `POST /student/menu/cancel`) hingga 3 menu aktif per hari, peringatan alergen otomatis (*medical review*) sesuai profil siswa, indikator *cut-off*, serta penetapan menu default otomatis pasca *cut-off*.
- **Riwayat & Ulasan (`/student/history`)**: Tingkat kehadiran pengambilan makanan, daftar riwayat distribusi, serta tambah/ubah/hapus rating & ulasan menu (`POST /student/review/save`, `DELETE /student/review/{id}`).
- **Profil Saya (`/student/profile`)**: Pembaruan nama (`POST /student/profile/name`), unggah avatar (`POST /student/profile/avatar`), serta pengelolaan daftar alergi, pantangan makanan, dan catatan medis (`POST /student/profile/allergies`).

### 3. Petugas SPPG (`/sppg/*`)
Dilindungi middleware `auth` dan `role:sppg,guru`:
- **Dashboard SPPG (`/sppg/dashboard`)**: Ringkasan porsi harian, sekolah mitra, sinkronisasi data operasional (`POST /sppg/dashboard/sync`), aktivitas distribusi & verifikasi, serta pembaruan status pengiriman per sekolah (`POST /sppg/distributions/{id}/status`).
- **Manajemen Siklus Menu (`/sppg/menu`)**: Tambah dan ubah menu reguler/khusus/cadangan beserta makronutrisi (`POST /sppg/menu`, `PUT /sppg/menu/{id}`), aktivasi/nonaktivasi menu harian dengan batas maksimal 3 menu aktif (`POST /sppg/menu/{id}/toggle`), serta penetapan menu default harian (`POST /sppg/menu/{id}/default`).
- **Preferensi & Pilihan Siswa (`/sppg/selections`, alias `/sppg/pilihan`)**: Rekapitulasi pilihan menu siswa per sekolah, penyimpanan preferensi (`POST /sppg/selections/save`), verifikasi pilihan/alergi berdasarkan NISN (`POST /sppg/selections/{nisn}/verify`), dan penetapan menu default otomatis untuk siswa yang belum memilih.
- **Review & Evaluasi (`/sppg/review`)**: KPI kepuasan siswa, distribusi rating, 3 menu terfavorit, daftar ulasan harian, dan pengiriman tanggapan dapur terhadap umpan balik sekolah (`POST /sppg/review/{id}/respond`).

### 4. Administrator (`/admin/*`)
Dilindungi middleware `auth` dan `role:admin`:
- **Dashboard Admin (`/admin/dashboard`)**: Ikhtisar KPI ekosistem (total siswa, sekolah, unit SPPG, dan staf), periode akademik aktif, ringkasan sekolah, serta log aktivitas sistem terbaru.
- **Manajemen Siswa (`/admin/students`)**: CRUD penuh data penerima MBG, pencarian & filter, sinkronisasi alergi siswa, serta rekap menu reguler vs khusus.
- **Manajemen Sekolah (`/admin/schools`)**: CRUD penuh sekolah penerima manfaat, kuota siswa, pemetaan unit SPPG, dan proteksi penghapusan jika masih memiliki relasi aktif.
- **Manajemen SPPG (`/admin/sppg`)**: CRUD penuh unit dapur SPPG, kapasitas produksi harian, status operasional, dan cakupan wilayah.
- **Manajemen Pengguna (`/admin/users`)**: CRUD penuh akun seluruh peran (`admin`, `sppg`, `student`), pengaturan status aktif/nonaktif, dan proteksi agar akun yang sedang masuk tidak terhapus.

---

## Teknologi yang Digunakan

- **Backend**: PHP 8.5 (`^8.3`), Laravel 13 (`^13.17`)
- **Frontend**: Laravel Blade Templates, Custom CSS3 Design System (`public/css/`), Vanilla JavaScript (`public/js/`), Vite 8 & Tailwind CSS v4 (tersedia untuk asset bundling)
- **Database**: MySQL 8.0 / MariaDB (lokal & Docker) atau SQLite (`:memory:` untuk pengujian PHPUnit)
- **Container & Tooling**: Docker & Docker Compose (PHP 8.5 Apache + MySQL 8.0), Composer, Laravel Pint, PHPUnit 12, Laravel Boost

---

## Struktur Direktori Utama

```text
SIM-MBG/
├── app/
│   ├── Console/Commands/
│   │   └── AssignDefaultMenusCommand.php   # Command `sppg:assign-default-menus`
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/AuthController.php
│   │   │   ├── Admin/                      # BaseAdmin, Dashboard, School, Sppg, Student, User
│   │   │   ├── SPPG/                       # BaseSppg, Dashboard, Menu, Review, Selection
│   │   │   ├── Student/                    # BaseStudent, Dashboard, History, Menu, Profile, Review
│   │   │   ├── Controller.php
│   │   │   ├── DashboardController.php     # Gateway redirect berdasarkan role
│   │   │   └── LandingController.php
│   │   └── Middleware/
│   │       └── CheckRole.php               # Middleware alias `role`
│   ├── Models/                             # 17 model Eloquent (User, Student, School, Menu, SppgUnit, dll.)
│   ├── Providers/
│   │   └── AppServiceProvider.php          # Locale Carbon (`id`) & view composer cut-off WITA
│   └── Services/
│       └── DefaultMenuAssignmentService.php
├── database/
│   ├── migrations/                         # Skema relasional lengkap SIM-MBG
│   ├── factories/
│   └── seeders/                            # DatabaseSeeder + 21 seeder master & transaksional
├── public/
│   ├── assets/                             # Ikon SVG dan gambar ilustrasi/menu
│   ├── css/                                # Stylesheet modular (reset, variables, global, components, layout, pages/*)
│   └── js/                                 # Script interaktivitas per halaman (main.js, pages/*)
├── resources/
│   └── views/
│       ├── index.blade.php                 # Landing page publik
│       ├── auth/                           # login, register, demo
│       ├── student/                        # dashboard, menu, history, profile
│       ├── sppg/                           # dashboard, menu, selections, review, partials/day-tabs-nav
│       └── admin/                          # dashboard, students, schools, sppg, users
├── routes/
│   ├── web.php                             # Definisi rute web, middleware role, dan endpoint CRUD/AJAX
│   └── console.php                         # Penjadwalan `sppg:assign-default-menus` setiap 5 menit
├── tests/
│   ├── Feature/                            # Feature test modul Admin, SPPG, dan Student
│   └── Unit/
├── Dockerfile                              # Image PHP 8.5 + Apache (TZ Asia/Makassar)
├── docker-compose.yml                      # Service `app` (:8001) & MySQL 8.0 `db` (:3307)
├── AGENTS.md                               # Panduan pengembangan tim & AI Agent
├── CLAUDE.md                               # Panduan Laravel Boost & konteks arsitektur proyek
└── DESIGN_SYSTEM.md                        # Hasil audit file Figma & catatan implementasi desain
```

---

## Panduan Instalasi & Menjalankan Proyek

### Opsi A — Menjalankan Secara Lokal

#### Prasyarat
- PHP >= 8.3 (direkomendasikan PHP 8.5)
- Composer
- MySQL 8.0 / MariaDB (atau SQLite)
- Node.js & NPM *(opsional, jika menggunakan Vite bundling)*

#### Langkah Setup

```bash
# 1. Install dependensi PHP
composer install

# 2. Salin konfigurasi environment & buat application key
cp .env.example .env
php artisan key:generate
```

> **Catatan Konfigurasi Database Lokal:** File `.env.example` menggunakan `DB_HOST=db` untuk kebutuhan Docker Compose. Jika menjalankan MySQL secara lokal di luar Docker, ubah `DB_HOST=127.0.0.1` (serta `DB_PORT`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai konfigurasi lokal) di file `.env`.

```bash
# 3. Jalankan migrasi beserta seeder data awal
php artisan migrate --seed

# 4. Jalankan server pengembangan Laravel
php artisan serve
```

Aplikasi dapat diakses di `http://localhost:8000`.

### Opsi B — Menjalankan dengan Docker Compose

```bash
# 1. Salin file environment
cp .env.example .env

# 2. Bangun dan jalankan container aplikasi (PHP 8.5 Apache) & MySQL 8.0
docker compose up -d --build

# 3. Buat application key dan jalankan migrasi + seeder di dalam container
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

- **Aplikasi Web**: `http://localhost:8001`
- **MySQL Host Port**: `3307` (dapat diubah melalui variabel `FORWARD_DB_PORT` di `.env`)

---

## Scheduler & Perintah Artisan Khusus

SIM-MBG menyediakan perintah Artisan untuk menetapkan menu default SPPG secara otomatis bagi siswa yang belum memilih menu setelah melewati batas *cut-off*:

```bash
# Menjalankan penetapan menu default untuk jadwal yang sudah melewati cut-off
php artisan sppg:assign-default-menus

# Atau menargetkan tanggal tertentu (YYYY-MM-DD)
php artisan sppg:assign-default-menus --date=2026-10-08
```

Perintah ini dijadwalkan otomatis setiap 5 menit di `routes/console.php`. Untuk mengaktifkan scheduler di lingkungan lokal, jalankan:

```bash
php artisan schedule:work
```

---

## Akun Demo Default (Hasil Seeder)

Selain melalui halaman **`/demo`** (login satu klik tanpa password), setelah menjalankan `php artisan migrate --seed` (atau `php artisan migrate:fresh --seed`) Anda dapat masuk di `/login` menggunakan akun berikut:

| Peran | Username / Email | Password | Keterangan |
|---|---|---|---|
| **Admin (Utama)** | `sysadmin` / `admin@simmbg.id` | `defaultPassword123!` | Default `config/auth.php`; dapat dikustomisasi lewat `.env` (`ADMIN_NAME`, `ADMIN_USERNAME`, `ADMIN_EMAIL`, `ADMIN_INITIAL_PASSWORD`) |
| **Admin (Cadangan)** | `admin` / `admin@mbg.go.id` | `password` | Dibuat otomatis oleh `AdminSeeder` selama admin utama bukan `admin` / `admin@mbg.go.id` |
| **Petugas SPPG** | `pgw.dhio` / `dhio@mbg.go.id` | `embegeh` | SPPG Denpasar Barat 01 (`/sppg/dashboard`) |
| **Petugas SPPG** | `pgw.edy` / `edy@mbg.go.id` | `embegeh` | SPPG Denpasar Barat 01 (`/sppg/dashboard`) |
| **Siswa** | `siswa` / `edy@sekolah.id` *(atau NISN `0081234567`)* | `123` | SMP Negeri 1 Denpasar (`/student/dashboard`) |

---

## Daftar Rute Utama

| Grup | URL Utama | Nama Rute | Controller |
|---|---|---|---|
| **Publik** | `/` | `landing` | `LandingController` |
| **Auth & Demo** | `/login`, `/demo`, `/demo/login`, `/register`, `/logout` | `login`, `demo`, `demo.login`, `register`, `logout` | `Auth\AuthController` |
| **Gateway** | `/dashboard` | `dashboard` | `DashboardController` |
| **Siswa** | `/student/dashboard`, `/student/menu`, `/student/history`, `/student/profile` *(+ aksi pickup, menu, review, profil)* | `student.*` | `Student\*Controller` |
| **SPPG** | `/sppg/dashboard`, `/sppg/menu`, `/sppg/selections`, `/sppg/review` *(+ aksi sync, distribusi, menu, pilihan, tanggapan)* | `sppg.*` | `SPPG\*Controller` |
| **Admin** | `/admin/dashboard`, `/admin/students`, `/admin/schools`, `/admin/sppg`, `/admin/users` *(CRUD penuh)* | `admin.*` | `Admin\*Controller` |

---

## Pengujian & Kualitas Kode

Pengujian fitur menggunakan **PHPUnit 12** dengan database SQLite `:memory:` (dikonfigurasi di `phpunit.xml`):

```bash
# Menjalankan seluruh test suite
php artisan test --compact

# Memformat file PHP yang berubah menggunakan Laravel Pint
vendor/bin/pint --dirty
```

---

## Dokumentasi Terkait

- [`AGENTS.md`](AGENTS.md) — Standar kode, pembagian modul tim, struktur Laravel + Blade + CSS/JS, dan aturan kolaborasi Git.
- [`DESIGN_SYSTEM.md`](DESIGN_SYSTEM.md) — Hasil audit file Figma SIM-MBG, spesifikasi token desain, dan catatan implementasi di Laravel.
- [`CLAUDE.md`](CLAUDE.md) — Panduan Laravel Boost dan ringkasan konteks proyek untuk AI Coding Assistant.
