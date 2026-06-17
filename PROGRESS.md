# SIA — Progress Tracker (Checklist Lintas Sesi)

> **Cara pakai:** File ini adalah sumber kebenaran status pengerjaan. Setiap selesai satu item,
> tandai `[x]`. Saat memulai sesi baru, baca bagian **"▶️ LANJUT DARI SINI"** di bawah.
>
> Update terakhir: 2026-06-17

---

## ▶️ LANJUT DARI SINI

**Status saat ini:** 🎉 **SEMUA 12 SPRINT SELESAI + AUDIT MENYELURUH LULUS.**
115 feature test (482 assertion) lulus + 42 live HTTP checks per-role lulus + build sukses.

### Audit menyeluruh (terakhir dijalankan) — **127 test, 546 assertion, 0 gagal**
- ✅ Lint 0 syntax error (app/, database/, routes/, tests/).
- ✅ 152 route bernama, tanpa duplikat.
- ✅ Smoke render: 340 request GET (semua route × 5 role) — 0 error 5xx.
- ✅ Otorisasi mutasi: semua POST/PUT/DELETE — pimpinan & mahasiswa ditolak di endpoint terlarang (0 bocor).
- ✅ Validasi input (10 form): batas SKS/kuota/bobot, enum salah, email invalid, duplikat, jam_selesai<mulai, jumlah negatif, upload non-gambar/oversize.
- ✅ Keamanan: SQL injection di search aman (binding), XSS tersimpan literal (di-escape React), eskalasi role via mass-assignment terblokir.
- ✅ Integrasi siklus penuh via endpoint nyata (admin→KRS→approve→presensi→nilai→bayar→dashboard) — 76 assertion.
- ✅ Audit 134 panggilan `route()` di JSX (tombol/link) — nama valid & arity param benar, 0 masalah.
- ✅ Live login 5 role + 42 halaman (positif 200 / negatif 403 / publik 200) — semua benar.
- 🐛 **Bug #1 diperbaiki:** `Jadwal` model tak punya relasi `nilai()` → `/dosen/nilai` error 500. Ditambahkan `Jadwal::nilai()`.
- 🐛 **Bug #2 diperbaiki:** URI `/wisuda` bentrok antara route staf `wisuda.index` & mahasiswa `mhs.wisuda.index` (nama staf tertimpa → halaman kelola wisuda tak bisa diakses). Prefix staf diubah ke `/kelola-wisuda`.

**Yang TIDAK bisa diuji otomatis di sini** (perlu browser sungguhan / Laravel Dusk):
eksekusi JS di browser, interaksi klik nyata di DOM, tampilan visual/CSS, error console JS. Server + aset build sudah dipastikan melayani 200; logika & data sudah lewat 127 test.

**Sisa pekerjaan = Fase 4 & 5 (operasional, bukan fitur baru):**
- **Fase 4 — Testing/UAT/Migrasi:** 112 feature test sudah jalan (RBAC, semua modul, kalkulasi). Yang tersisa: unit test tambahan untuk service (target coverage ≥70%), load test (k6), security test (OWASP ZAP), UAT bersama pengguna, script ETL migrasi data dari sistem lama.
- **Fase 5 — Go-Live:** deploy ke server/VPS, setup queue worker (Horizon/Redis), monitoring (Sentry/UptimeRobot/Telescope), backup otomatis, SSL, training & handover.

**Peningkatan opsional yang tercatat sebagai TODO (lihat catatan tiap sprint):**
- Blokir KRS jika ada tunggakan keuangan (`KrsController::store`).
- Blokir KRS jika kehadiran < 75% (`KrsController::addDetail`).
- Upgrade cek prasyarat KRS dari "pernah diambil" → "lulus (huruf≠E)" pakai `NilaiCalculator::lulus()`.
- Notifikasi email (Mailable; `MAIL_MAILER=log` di lokal), real-time (Echo + Soketi).
- Kalender akademik interaktif, legalisir dokumen online.

**Komponen reusable (service):** `CsvExporter`, `NimGenerator`, `AuditLogger`, `JadwalConflictChecker`,
`NilaiCalculator`, `IpCalculator`, `DendaCalculator`, `PaymentService`, `PredikatCalculator`,
`KelulusanService`, `QrGenerator`, `NotificationService`.
**React:** `FlashMessage`, `Pagination`, `Modal`; nav `buildMenu()` data-driven; dashboard per-role.

**Akun demo (password semua: `password`):**
| Email | Role |
|-------|------|
| admin@sia.test | admin |
| pimpinan@sia.test | pimpinan |
| staf@sia.test | staf |
| dosen@sia.test | dosen |
| mahasiswa@sia.test | mahasiswa |

**Perintah menjalankan project (dari folder `sia-app/`):**
```bash
php artisan serve      # http://localhost:8000
npm run dev            # Vite dev server (terminal terpisah)
php artisan queue:work # worker antrian (terminal terpisah)
php artisan test       # jalankan test (pakai DB: sia_db_test)
```

**Setup ulang DB (jika perlu):**
```bash
php artisan migrate:fresh --seed
```

---

## Deviasi dari Plan Asli (dicatat sengaja)

| Plan | Implementasi | Alasan |
|------|--------------|--------|
| Laravel 11 (PHP 8.3) | **Laravel 13 (PHP 8.5)** | Versi terbaru terpasang di environment; kompatibel |
| Redis via phpredis | **predis** (client PHP murni) | Ekstensi phpredis belum terpasang; predis cukup untuk lokal |
| Upload ke MinIO (Sprint 2) | **Local disk** (`storage/app/public`) | Konsisten dgn tech stack "local-first" di plan |
| Frontend React/Vue | **React 18 + Inertia + Breeze** | Dipilih React+Inertia sesuai tech stack |
| DB user `postgres` | **`miutanoshii`** (superuser lokal, tanpa password) | Default Homebrew PostgreSQL macOS |

---

## Fase 0 — Perencanaan & Analisis
> Dokumen non-kode (BRD/SRS/ERD/RAB) — di luar scope implementasi kode. Dilewati untuk pembangunan aplikasi.
- [x] Setup repository & struktur awal project (scaffold)
- [ ] Dokumen BRD/SRS/ERD/RAB *(manual, bukan kode)*

## Fase 1 — Desain & Arsitektur Teknis
- [x] Boilerplate Laravel + React/Inertia running di lokal
- [x] Setup environment lokal (.env: PostgreSQL + Redis)
- [x] Konfigurasi local disk storage (`storage:link`) — *cek saat Sprint 2*
- [ ] Wireframe/prototype Figma *(desain, bukan kode)*
- [ ] Design system & component library
- [ ] CI/CD pipeline (GitHub Actions)
- [ ] API design document (`docs/api-design.md`)

## Fase 2 — Modul Inti

### Sprint 1 — Autentikasi & Manajemen Pengguna ✅ SELESAI
- [x] Login / logout (Breeze)
- [x] Register + reset password via email (Breeze)
- [x] Profil pengguna (Breeze)
- [x] Role & Permission (RBAC) — model, seeder (RbacSeeder), middleware `role`/`permission`
- [x] Role-based access control diterapkan ke route (`/admin/*` → `role:admin`)
- [x] Manajemen pengguna oleh admin (CRUD, reset password, aktif/nonaktif)
- [x] Audit log aktivitas (`AuditLogger` service + login/logout listener + viewer)
- [x] Penegakan akun nonaktif (middleware `EnsureUserIsActive`)
- [x] Feature test (7 test, semua lulus)

### Sprint 2 — Manajemen Mahasiswa ✅ SELESAI
- [x] CRUD mahasiswa oleh admin/staf (`Akademik/MahasiswaController` + halaman `Akademik/Mahasiswa/*`)
- [x] Registrasi mahasiswa baru + generate NIM otomatis (`NimGenerator`, format `2026010001`) + auto-buat akun user role mahasiswa
- [x] Status: Aktif / Cuti / Non-aktif / DO / Lulus
- [x] Upload foto ke local disk (`storage/app/public/mahasiswa/foto`)
- [x] Pencarian & filter (nama/NIM, prodi, status, angkatan)
- [x] Export data — CSV (native, `CsvExporter`) + PDF (DomPDF, view `pdf/mahasiswa`)
- [x] Master data prasyarat: CRUD Fakultas & Prodi (`Master/*`)
- [x] Feature test (Mahasiswa 9 + Master 3, semua lulus)
> Catatan: Excel pakai CSV (UTF-8 BOM) karena `maatwebsite/excel`+phpspreadsheet belum support PHP 8.5.

### Sprint 3 — Manajemen Dosen & Staf ✅ SELESAI
- [x] CRUD dosen (`SDM/DosenController`) & staf (`SDM/StafController`) + auto-buat akun user
- [x] Upload dokumen dosen (SK/Ijazah/Sertifikat/Lainnya) ke local disk (`dokumen` json) + hapus
- [x] Manajemen kepangkatan & jabatan fungsional (dropdown jabatan, field golongan)
- [x] Export data dosen (CSV + PDF) & staf (CSV)
- [x] Feature test (6 test, semua lulus)
> Migrasi tambahan: `..._add_dokumen_to_dosen` (kolom json `dokumen`).

### Sprint 4 — Akademik & Kurikulum ✅ SELESAI
- [x] CRUD mata kuliah (`Akademik/MataKuliahController` + `MataKuliah/Index`,`Form`)
- [x] Pengelolaan kurikulum per prodi (`KurikulumController` + halaman `Index`,`Kelola`)
- [x] Mata kuliah wajib / pilihan (field `jenis`)
- [x] Pengaturan prasyarat MK (self-relation, sync di update, guard anti self-prasyarat)
- [x] Kelola MK dalam kurikulum + semester (pivot `kurikulum_mk`) + total SKS
- [x] Feature test (5 test, semua lulus)
- [ ] Kalender akademik → ditunda ke Sprint 12 (fitur pendukung)

### Sprint 5 — Jadwal Kuliah & Ujian ✅ SELESAI
- [x] Penjadwalan kuliah per semester (`Akademik/JadwalController` + `Jadwal/Index`,`Form`)
- [x] Manajemen ruang (`Master/RuangController`) + **deteksi konflik jadwal** (`JadwalConflictChecker`: bentrok ruang & dosen)
- [x] Penjadwalan ujian UTS & UAS (`JadwalUjianController`) + deteksi konflik ruang per tanggal
- [x] Tampilan jadwal + filter per dosen/ruang/semester
- [x] Export jadwal (PDF landscape `pdf/jadwal`)
- [x] Refactor nav jadi dropdown data-driven (`buildMenu()`)
- [x] Feature test (7 test, fokus konflik — semua lulus)
- [ ] Export iCal → opsional, ditunda

### Sprint 6 — KRS Online ✅ SELESAI
- [x] Pengisian KRS oleh mahasiswa (`Mahasiswa/KrsController` + `Krs/Index`,`Show`)
- [x] Validasi batas SKS per semester (maks 24, `KrsController::MAX_SKS`)
- [x] Cek prasyarat mata kuliah (berbasis "MK pernah diambil di KRS disetujui"; TODO: pakai nilai lulus setelah Sprint 8)
- [x] Cek kuota kelas (terisi vs `jadwal.kuota`)
- [x] Approval KRS oleh dosen wali (`Dosen/KrsApprovalController`, hanya untuk mahasiswa bimbingan)
- [x] Revisi KRS (tolak → status ditolak + catatan → mahasiswa bisa edit lagi)
- [x] Cetak KRS (PDF `pdf/krs`, hanya setelah disetujui)
- [x] Menu nav untuk mahasiswa & dosen
- [x] Feature test (8 test, alur end-to-end + semua validasi)
- [ ] Notifikasi status KRS → ditunda Sprint 12 (in-app/email)

## Fase 3 — Modul Lanjutan

### Sprint 7 — Presensi & Absensi ✅ SELESAI
- [x] Input presensi per pertemuan oleh dosen (`Dosen/PresensiController` + `Presensi/Index`,`Jadwal`,`Pertemuan`)
- [x] Presensi via QR code per sesi (`qr_token`+`qr_expired_at`, mahasiswa scan → `PresensiScanController`; QR digenerate client-side via `qrcode` npm)
- [x] Rekap kehadiran per mata kuliah (% hadir/total pertemuan)
- [x] Penanda otomatis jika kehadiran < 75% (`MIN_KEHADIRAN`, flag "memenuhi")
- [x] Feature test (7 test: buat pertemuan, simpan presensi, scan QR valid/expired/non-peserta, rekap <75%)
- [ ] Blokir KRS jika kehadiran < syarat → TODO (integrasi ke `KrsController::addDetail`)

### Sprint 8 — Nilai & Penilaian ✅ SELESAI
- [x] Setup komponen & bobot nilai per MK (validasi total 100%, `Dosen/NilaiController::setupKomponen`)
- [x] Input nilai per komponen oleh dosen (grid `Dosen/Nilai/Show`)
- [x] Kalkulasi nilai akhir & konversi huruf A/B+/B/C+/C/D/E (`NilaiCalculator`)
- [x] Kalkulasi IPS & IPK otomatis (`IpCalculator`)
- [x] KHS per semester (PDF `pdf/khs`)
- [x] Transkrip nilai (PDF `pdf/transkrip`) + total SKS lulus
- [x] Lock nilai (`nilai.locked`, tak bisa diubah setelah dikunci)
- [x] Mahasiswa lihat KHS/transkrip (`Mahasiswa/NilaiController` + `Nilai/Index`)
- [x] Feature test (6 test: konversi nilai, validasi bobot, alur+lock, IPS/IPK, view+PDF, otorisasi)

### Sprint 9 — Keuangan Mahasiswa ✅ SELESAI
- [x] Generate tagihan SPP/UKT massal per prodi/angkatan (`Keuangan/TagihanController`, skip duplikat)
- [x] Integrasi payment gateway (mode simulasi sandbox `PaymentService` + callback `/api/pembayaran/callback`)
- [x] Pembayaran VA / transfer / e-wallet (mahasiswa `KeuanganController::pay`)
- [x] Riwayat transaksi
- [x] Manajemen beasiswa & pengurangan tagihan (`BeasiswaController`)
- [x] Denda keterlambatan otomatis (`DendaCalculator`, 5% jika lewat due_date, live)
- [x] Laporan ringkas (summary total/lunas/belum lunas di index tagihan)
- [x] Cetak bukti pembayaran PDF (`pdf/bukti-pembayaran`)
- [x] Routing API diaktifkan (`routes/api.php`)
- [x] Feature test (9 test: generate, denda, bayar+bukti, callback, beasiswa, otorisasi)
- [ ] Blokir layanan jika ada tunggakan → TODO (cek di `KrsController::store`)

### Sprint 10 — Wisuda & Kelulusan ✅ SELESAI
- [x] Cek syarat kelulusan otomatis (`KelulusanService`: SKS≥144, IPK≥2.0, bebas tunggakan)
- [x] Pendaftaran wisuda online (`Mahasiswa/WisudaController`, upload dokumen ke local disk)
- [x] Upload dokumen persyaratan (multi-file)
- [x] Verifikasi & persetujuan staf (`Wisuda/WisudaController`, hanya jika eligible)
- [x] Generate ijazah digital (PDF `pdf/ijazah` + QR via `QrGenerator`/endroid)
- [x] Verifikasi ijazah publik (`IjazahVerificationController`, tanpa login)
- [x] Predikat otomatis (`PredikatCalculator`: Cum Laude/Sangat Memuaskan/Memuaskan)
- [x] Feature test (9 test, semua lulus)
- [ ] Legalisir dokumen online → ditunda (opsional)

### Sprint 11 — Laporan & Dashboard ✅ SELESAI
- [x] Dashboard per role (`DashboardController` + `Dashboard.jsx`): mahasiswa/dosen/pimpinan/admin-staf
- [x] Dashboard pimpinan (statistik per prodi, rata IPK, lulusan, DO)
- [x] Laporan akademik: distribusi nilai huruf, status mahasiswa, rekap per prodi (`Laporan/LaporanController`)
- [x] Laporan PDDIKTI/Forlap (export CSV `laporan.pddikti`)
- [x] Filter per prodi/angkatan
- [x] Nav Laporan untuk pimpinan/admin/staf (permission `laporan.view`)
- [x] Feature test (5 test, semua lulus)

### Sprint 12 — Notifikasi & Pendukung ✅ SELESAI
- [x] Notifikasi in-app (`AppNotification` + `NotificationService` + lonceng di navbar + halaman `Notifikasi/Index`)
- [x] Notifikasi terintegrasi: KRS disetujui/ditolak, surat diproses, pengumuman terbit
- [x] Manajemen pengumuman & berita (`PengumumanController` kelola admin/staf + view semua role, target per role)
- [x] Pengajuan surat online (`Mahasiswa/SuratController` ajukan + `Staf/SuratController` proses+upload PDF)
- [x] EDOM evaluasi dosen (`EdomController`, kuesioner 5 aspek skala 1-5 per kelas)
- [x] Feature test (7 test, semua lulus)
- [ ] Notifikasi email / real-time (Echo+Soketi) -> TODO opsional
- [ ] Kalender akademik interaktif -> TODO opsional


## Fase 4 — Testing, UAT, Migrasi
- [ ] Unit test service class (≥70% coverage)
- [ ] Feature test semua endpoint
- [ ] Integration test antar modul
- [ ] Load test (k6)
- [ ] Security test
- [ ] UAT & sign-off
- [ ] Script ETL migrasi data

## Fase 5 — Go-Live & Stabilisasi
- [ ] Deploy production
- [ ] Pelatihan
- [ ] Monitoring (Sentry/UptimeRobot/Telescope)
- [ ] Backup otomatis
- [ ] Handover & runbook

---

## Skema Database — Status Migrasi & Model
> ✅ Semua migrasi & model selesai dan terverifikasi (migrate sukses, semua model resolve).
- [x] roles, permissions, role_permissions (RBAC)
- [x] (extend) users: role_id, is_active
- [x] audit_logs
- [x] fakultas
- [x] prodi
- [x] mahasiswa
- [x] dosen
- [x] staf
- [x] mata_kuliah
- [x] kurikulum, kurikulum_mk, prasyarat
- [x] ruang
- [x] jadwal
- [x] jadwal_ujian
- [x] krs, krs_detail
- [x] pertemuan, presensi
- [x] nilai, nilai_komponen
- [x] tagihan, pembayaran, beasiswa
- [x] kelulusan, wisuda, pendaftaran_wisuda
