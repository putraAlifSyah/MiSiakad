# MiSiakad — Sistem Informasi Akademik (SIA)

Sistem Informasi Akademik berbasis web untuk perguruan tinggi: mengelola seluruh siklus akademik mulai dari pendaftaran mahasiswa, KRS, jadwal, presensi, penilaian, keuangan, hingga wisuda & ijazah digital. Dibangun sebagai **monolith modular** dengan Laravel + React (Inertia.js) dan PostgreSQL.

> Status: **12 modul (sprint) selesai**, 127 automated test (546 assertion) lulus, terverifikasi end-to-end.

---

## Daftar Isi

- [Fitur Utama](#fitur-utama)
- [Peran Pengguna (Role)](#peran-pengguna-role)
- [Tech Stack](#tech-stack)
- [Prasyarat](#prasyarat)
- [Instalasi](#instalasi)
- [Konfigurasi `.env`](#konfigurasi-env)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Akun Demo](#akun-demo)
- [Dokumentasi Fitur per Modul](#dokumentasi-fitur-per-modul)
- [Struktur Proyek](#struktur-proyek)
- [Skema Database](#skema-database)
- [API](#api)
- [Pengujian](#pengujian)
- [Panduan Pengguna](#panduan-pengguna)
- [Catatan & Deviasi](#catatan--deviasi)

---

## Fitur Utama

| # | Modul | Ringkasan |
|---|-------|-----------|
| 1 | **Autentikasi & RBAC** | Login, reset password, profil, 5 role + permission, audit log, blokir akun nonaktif |
| 2 | **Manajemen Mahasiswa** | CRUD, generate NIM otomatis, status, foto, cari/filter, export CSV/PDF, master Fakultas & Prodi |
| 3 | **Manajemen Dosen & Staf** | CRUD + akun otomatis, upload dokumen (SK/ijazah/sertifikat), jabatan fungsional, export |
| 4 | **Akademik & Kurikulum** | CRUD mata kuliah, kurikulum per prodi, prasyarat MK, mata kuliah wajib/pilihan |
| 5 | **Jadwal Kuliah & Ujian** | Penjadwalan + **deteksi konflik otomatis** (ruang & dosen), jadwal UTS/UAS, export PDF, master Ruang |
| 6 | **KRS Online** | Pengisian KRS, validasi SKS & kuota & prasyarat, approval dosen wali, cetak KRS PDF |
| 7 | **Presensi & Absensi** | Input presensi per pertemuan, **presensi via QR code**, rekap kehadiran + penanda < 75% |
| 8 | **Nilai & Penilaian** | Komponen & bobot nilai, kalkulasi nilai akhir + huruf, IPS/IPK otomatis, KHS & transkrip PDF, kunci nilai |
| 9 | **Keuangan** | Generate tagihan SPP/UKT massal, pembayaran (gateway sandbox + callback), denda otomatis, beasiswa, bukti PDF |
| 10 | **Wisuda & Kelulusan** | Cek syarat otomatis, pendaftaran wisuda, **ijazah digital PDF + QR**, verifikasi publik, predikat otomatis |
| 11 | **Laporan & Dashboard** | Dashboard per role, statistik akademik, distribusi nilai, export PDDIKTI |
| 12 | **Notifikasi & Pendukung** | Notifikasi in-app, pengumuman, pengajuan surat online, EDOM (evaluasi dosen) |

---

## Peran Pengguna (Role)

| Role | Akses utama |
|------|-------------|
| **Admin** | Akses penuh: manajemen pengguna, semua modul akademik & keuangan, audit log |
| **Staf Akademik** | Manajemen mahasiswa/dosen/akademik, jadwal, keuangan, wisuda, surat, pengumuman |
| **Dosen** | Persetujuan KRS (sebagai dosen wali), presensi, input nilai kelas yang diampu |
| **Mahasiswa** | KRS, lihat nilai (KHS/transkrip), keuangan, wisuda, surat online, EDOM, presensi QR |
| **Pimpinan** | Dashboard statistik & laporan akademik (read-only) |

---

## Tech Stack

```
Backend      : Laravel 13 (PHP 8.5)
Frontend     : React 18 + Inertia.js + Vite + Tailwind CSS
Database     : PostgreSQL 16
Cache/Session/Queue : Redis 7 (via predis)
Auth         : Laravel Breeze
PDF          : barryvdh/laravel-dompdf
QR Code      : endroid/qr-code (server) + qrcode (client)
Pembayaran   : Abstraksi gateway (mode simulasi sandbox; siap Midtrans/Xendit)
Testing      : PHPUnit (127 feature/unit test)
```

---

## Prasyarat

Pastikan terpasang di sistem Anda:

- **PHP** ≥ 8.3 (diuji pada 8.5) dengan ekstensi: `pdo_pgsql`, `gd`, `mbstring`, `openssl`
- **Composer** ≥ 2.7
- **Node.js** ≥ 20 & npm
- **PostgreSQL** ≥ 16
- **Redis** ≥ 7 (opsional untuk lokal; bisa diganti driver `database`/`file`)

> **macOS:** disarankan [Laravel Herd](https://herd.laravel.com) + `brew install postgresql@16 redis`.
> **Windows:** disarankan [Laragon](https://laragon.org).

---

## Instalasi

```bash
# 1. Clone repositori
git clone https://github.com/putraAlifSyah/MiSiakad.git
cd MiSiakad

# 2. Install dependency
composer install
npm install

# 3. Siapkan environment
cp .env.example .env
php artisan key:generate

# 4. Buat database PostgreSQL
psql -U <user> -c "CREATE DATABASE sia_db;"

# 5. Sesuaikan kredensial DB di .env (lihat bagian berikut), lalu migrasi + seed
php artisan migrate --seed

# 6. Symlink storage (untuk file upload yang bisa diakses publik)
php artisan storage:link

# 7. Build aset frontend
npm run build
```

---

## Konfigurasi `.env`

Bagian penting yang perlu disesuaikan:

```env
APP_NAME="SIA Kampus"
APP_URL=http://localhost:8000
APP_LOCALE=id

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sia_db
DB_USERNAME=postgres        # sesuaikan; di Homebrew macOS biasanya username sistem
DB_PASSWORD=                # isi sesuai konfigurasi PostgreSQL Anda

# Redis (opsional). Jika tidak pakai Redis, ganti ketiganya ke "database" atau "file".
CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
REDIS_CLIENT=predis

FILESYSTEM_DISK=local

# Email — di lokal cukup "log" (email tertulis ke storage/logs/laravel.log)
MAIL_MAILER=log
```

> **Tanpa Redis?** Ubah `CACHE_STORE=database`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database` lalu jalankan `php artisan migrate`.

---

## Menjalankan Aplikasi

Buka 3 terminal (dari folder proyek):

```bash
php artisan serve        # Terminal 1 → http://localhost:8000
npm run dev              # Terminal 2 → Vite dev server (hot reload)
php artisan queue:work   # Terminal 3 → worker antrian (notifikasi, dll)
```

Akses di browser: **http://localhost:8000**

---

## Akun Demo

Setelah `php artisan migrate --seed`, tersedia akun berikut (password semua: **`password`**):

| Email | Role |
|-------|------|
| `admin@sia.test` | Admin |
| `pimpinan@sia.test` | Pimpinan |
| `staf@sia.test` | Staf Akademik |
| `dosen@sia.test` | Dosen |
| `mahasiswa@sia.test` | Mahasiswa |

Seeder juga membuat data contoh (1 fakultas, 1 prodi, 3 mata kuliah, 3 jadwal semester ganjil 2026) sehingga alur **KRS → presensi → nilai → keuangan → wisuda** dapat langsung dicoba.

---

## Dokumentasi Fitur per Modul

### 1. Autentikasi & Manajemen Pengguna
- Login/logout, registrasi, reset password via email, halaman profil.
- **RBAC**: 5 role (admin, pimpinan, staf, dosen, mahasiswa) dengan 12 permission. Middleware `role:` dan `permission:` menjaga setiap route.
- **Manajemen pengguna** (admin): CRUD, reset password, aktif/nonaktif, cari & filter per role.
- **Audit log**: mencatat login/logout dan setiap aksi penting (create/update/delete) beserta IP & user agent.
- Akun nonaktif otomatis ditolak masuk.

### 2. Manajemen Mahasiswa
- CRUD mahasiswa oleh admin/staf; **NIM digenerate otomatis** (format `{angkatan}{prodi}{urut}`, mis. `2026010001`).
- Akun login mahasiswa dibuat otomatis (password awal `password`).
- Status: Aktif / Cuti / Non-aktif / DO / Lulus.
- Upload foto, pencarian & filter (nama/NIM/prodi/status/angkatan), export **CSV & PDF**.
- Master data: CRUD **Fakultas** & **Program Studi** (jenjang, akreditasi).

### 3. Manajemen Dosen & Staf
- CRUD dosen & staf + akun login otomatis.
- Upload dokumen dosen (SK, ijazah, sertifikat, lainnya) ke penyimpanan lokal.
- Manajemen jabatan fungsional (Asisten Ahli → Guru Besar) & golongan.
- Export data dosen (CSV/PDF) & staf (CSV).

### 4. Akademik & Kurikulum
- CRUD mata kuliah (kode, SKS, semester, jenis wajib/pilihan).
- Kurikulum per prodi + pengelolaan mata kuliah dalam kurikulum (dengan semester & total SKS).
- Pengaturan **prasyarat mata kuliah** (relasi antar-MK).

### 5. Jadwal Kuliah & Ujian
- Penjadwalan kuliah per semester (MK, dosen, ruang, hari, jam, kelas, kuota).
- **Deteksi konflik otomatis**: menolak jadwal jika ruang atau dosen bentrok pada hari & jam yang beririsan.
- Penjadwalan ujian UTS/UAS + deteksi konflik ruang per tanggal.
- Filter (semester/dosen/ruang), export jadwal **PDF**. Master **Ruang**.

### 6. KRS Online
- Mahasiswa membuat KRS per semester, memilih jadwal yang tersedia.
- Validasi otomatis: **batas 24 SKS**, **kuota kelas**, **prasyarat MK**, anti-duplikat semester.
- Alur status: `draft → diajukan → disetujui / ditolak` (ditolak dapat direvisi).
- **Approval oleh dosen wali** (hanya mahasiswa bimbingannya).
- Cetak KRS **PDF** setelah disetujui. Notifikasi status terkirim ke mahasiswa.

### 7. Presensi & Absensi
- Dosen membuat pertemuan & menginput presensi (hadir/izin/sakit/alpha) untuk peserta kelas (dari KRS disetujui).
- **Presensi mandiri via QR code**: tiap pertemuan punya token QR (aktif 3 jam); mahasiswa scan untuk hadir.
- Rekap kehadiran per mahasiswa + penanda otomatis bila **< 75%**.

### 8. Nilai & Penilaian
- Dosen menyusun komponen & bobot nilai (mis. Tugas 30% / UTS 30% / UAS 40%, total wajib 100%).
- Input nilai per komponen → **nilai akhir, huruf (A/B+/B/C+/C/D/E), bobot mutu** dihitung otomatis.
- **IPS** (per semester) & **IPK** (kumulatif) otomatis.
- Mahasiswa mengunduh **KHS** (per semester) & **Transkrip** dalam PDF.
- Dosen dapat **mengunci** nilai agar tidak bisa diubah lagi.

### 9. Keuangan Mahasiswa
- Generate tagihan **SPP/UKT** massal per prodi/angkatan (anti-duplikat).
- **Pembayaran** via Virtual Account/transfer/e-wallet — mode **simulasi sandbox** (langsung lunas), siap diganti Midtrans/Xendit. Endpoint **callback** tersedia untuk gateway nyata.
- **Denda keterlambatan** otomatis (5% bila lewat jatuh tempo).
- Manajemen **beasiswa** & potongan tagihan. Riwayat transaksi + **bukti pembayaran PDF**.

### 10. Wisuda & Kelulusan
- **Cek syarat kelulusan otomatis**: total SKS lulus ≥ 144, IPK ≥ 2.0, bebas tunggakan.
- Mahasiswa mendaftar wisuda online + upload dokumen (hanya jika memenuhi syarat).
- Staf memverifikasi → otomatis membuat data kelulusan (IPK akhir, total SKS, no. ijazah, **predikat**).
- **Predikat otomatis**: Cum Laude / Sangat Memuaskan / Memuaskan.
- **Ijazah digital PDF + QR code**; QR mengarah ke halaman **verifikasi publik** (tanpa login).

### 11. Laporan & Dashboard
- **Dashboard kontekstual per role** (mahasiswa: IPK/SKS/tagihan/KRS; dosen: kelas & KRS pending; pimpinan: statistik agregat).
- Laporan statistik: distribusi nilai, status mahasiswa, rekap per prodi (rata IPK, lulus, DO).
- **Export PDDIKTI/Forlap** (CSV) dengan filter prodi/angkatan.

### 12. Notifikasi & Fitur Pendukung
- **Notifikasi in-app** (lonceng + badge) — terkirim saat KRS disetujui/ditolak, surat diproses, pengumuman terbit.
- **Pengumuman** kampus (target per role) — dikelola admin/staf, dilihat semua role.
- **Pengajuan surat online** (aktif kuliah, rekomendasi) — mahasiswa ajukan, staf proses & unggah PDF.
- **EDOM** — kuesioner evaluasi dosen (5 aspek, skala 1–5) per kelas yang diambil.

---

## Struktur Proyek

```
sia-app/
├── app/
│   ├── Http/Controllers/      # per modul: Admin, Akademik, SDM, Keuangan, Wisuda, Dosen, Mahasiswa, Laporan, Master
│   ├── Http/Middleware/       # EnsureUserHasRole, EnsureUserHasPermission, EnsureUserIsActive
│   ├── Models/                # 30 Eloquent model
│   └── Services/              # NimGenerator, NilaiCalculator, IpCalculator, JadwalConflictChecker,
│                              # DendaCalculator, PaymentService, PredikatCalculator, KelulusanService,
│                              # QrGenerator, CsvExporter, AuditLogger, NotificationService
├── database/
│   ├── migrations/            # skema lengkap (auth, struktur, akademik, KRS, presensi, nilai, keuangan, wisuda, pendukung)
│   └── seeders/               # RbacSeeder + DatabaseSeeder (akun demo + data contoh)
├── resources/js/
│   ├── Pages/                 # halaman Inertia/React per modul
│   ├── Components/            # FlashMessage, Pagination, Modal, dll (reusable)
│   └── Layouts/               # AuthenticatedLayout (nav dropdown data-driven), GuestLayout
├── resources/views/pdf/       # template PDF (mahasiswa, dosen, jadwal, krs, khs, transkrip, ijazah, bukti)
├── routes/web.php             # seluruh route aplikasi
├── routes/api.php             # callback pembayaran
└── tests/Feature/             # 127 test (per modul + smoke + lifecycle + auth + validasi/keamanan)
```

---

## Skema Database

Tabel utama (≈30): `users`, `roles`, `permissions`, `role_permissions`, `audit_logs`, `fakultas`, `prodi`,
`mahasiswa`, `dosen`, `staf`, `mata_kuliah`, `kurikulum`, `kurikulum_mk`, `prasyarat`, `ruang`, `jadwal`,
`jadwal_ujian`, `krs`, `krs_detail`, `pertemuan`, `presensi`, `nilai`, `nilai_komponen`, `tagihan`,
`pembayaran`, `beasiswa`, `wisuda`, `kelulusan`, `pendaftaran_wisuda`, `app_notifications`, `pengumuman`,
`surat`, `edom`.

---

## API

`POST /api/pembayaran/callback` — endpoint callback untuk payment gateway (Midtrans/Xendit).

```json
{ "transaction_id": "SIM-XXXX", "status": "sukses" }
```

Menandai pembayaran sukses/gagal & memperbarui status tagihan. (Untuk produksi: tambahkan verifikasi signature gateway.)

---

## Pengujian

```bash
php artisan test
```

Memerlukan database test `sia_db_test` (PostgreSQL). Buat sekali:

```bash
psql -U <user> -c "CREATE DATABASE sia_db_test;"
```

Cakupan: **127 test / 546 assertion** — meliputi setiap modul (positif & negatif), smoke-render seluruh halaman untuk semua role, integrasi siklus penuh, otorisasi mutasi, validasi input, dan keamanan (SQL injection, XSS, mass-assignment).

---

## Panduan Pengguna

Panduan langkah-demi-langkah per role tersedia di **[`docs/PANDUAN-PENGGUNA.md`](docs/PANDUAN-PENGGUNA.md)**.

---

## Catatan & Deviasi

- Dibangun pada **Laravel 13 / PHP 8.5** (rencana awal menyebut Laravel 11) — kompatibel & terbaru.
- Redis memakai client **predis** (PHP murni) agar tidak butuh ekstensi phpredis.
- Upload file memakai **local disk** (`storage/app/public`).
- Export "Excel" memakai **CSV (UTF-8 BOM)** — terbuka mulus di Excel — karena phpspreadsheet belum mendukung PHP 8.5.
- Pembayaran berjalan dalam **mode simulasi** untuk pengembangan lokal; ganti `PaymentService` untuk integrasi gateway nyata.

---

*Dibangun mengikuti dokumen `SIA_Implementation_Plan.md`. Lihat `PROGRESS.md` untuk status detail tiap modul.*
