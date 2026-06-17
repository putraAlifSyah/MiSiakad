# Panduan Pengguna MiSiakad

Panduan langkah-demi-langkah penggunaan Sistem Informasi Akademik untuk setiap peran.
Login di **http://localhost:8000/login**. Akun demo (password: `password`): `admin@`, `staf@`, `dosen@`, `mahasiswa@`, `pimpinan@` `sia.test`.

Setiap pengguna memiliki **lonceng notifikasi** 🔔 (kanan atas) dan menu **Pengumuman** di semua halaman.

---

## 👤 Admin

Admin memiliki akses ke seluruh sistem. Menu: **Akademik, SDM, Master, Keuangan, Wisuda, Laporan, Komunikasi, Admin**.

### Manajemen Pengguna (menu Admin → Pengguna)
1. Klik **+ Pengguna Baru** → isi nama, email, role, password → **Simpan**.
2. **Edit** untuk mengubah data / **Reset Password** / aktif-nonaktifkan.
3. Akun nonaktif tidak bisa login.

### Audit Log (menu Admin → Audit Log)
- Melihat seluruh aktivitas (login, perubahan data) lengkap dengan pelaku, waktu, IP.

> Admin juga dapat melakukan semua tugas Staf (lihat bawah).

---

## 🧑‍💼 Staf Akademik

Menu: **Akademik, SDM, Master, Keuangan, Wisuda, Komunikasi, Laporan**.

### Langkah Setup Awal (urutan disarankan)
1. **Master → Fakultas**: tambah fakultas.
2. **Master → Prodi**: tambah program studi (pilih fakultas, jenjang, akreditasi).
3. **Master → Ruang**: tambah ruang kelas + kapasitas.
4. **SDM → Dosen**: tambah dosen (akun login otomatis dibuat).
5. **Akademik → Mahasiswa**: tambah mahasiswa (NIM & akun otomatis). Set dosen wali bila perlu.
6. **Akademik → Mata Kuliah**: tambah MK; atur prasyarat saat edit.
7. **Akademik → Kurikulum**: buat kurikulum, klik **Kelola MK** untuk menyusun MK + semester.
8. **Akademik → Jadwal Kuliah**: buat jadwal. Sistem **menolak otomatis** bila ruang/dosen bentrok.
9. **Akademik → Jadwal Ujian**: jadwalkan UTS/UAS.

### Keuangan (menu Keuangan)
- **Tagihan → + Generate Tagihan**: buat tagihan SPP/UKT massal (pilih prodi/angkatan, jumlah, jatuh tempo). Mahasiswa yang sudah punya tagihan sejenis dilewati.
- **Beasiswa**: tambah beasiswa + opsi potong tagihan langsung.

### Wisuda (menu Wisuda → Periode & Pendaftaran)
1. Tambah **periode wisuda**.
2. Klik **Pendaftaran** untuk melihat pendaftar + status syarat kelulusan tiap mahasiswa.
3. **Verifikasi** (jika memenuhi syarat) → otomatis membuat kelulusan, no. ijazah, & predikat. Atau **Tolak**.

### Komunikasi
- **Pengumuman**: buat/terbitkan pengumuman (target: semua atau role tertentu) → notifikasi terkirim otomatis.
- **Surat Masuk**: proses pengajuan surat mahasiswa (ubah status, unggah file PDF surat jadi).

### Export
- Data mahasiswa/dosen → tombol **Export CSV / PDF** di halaman daftar.

---

## 👨‍🏫 Dosen

Menu: **Pengajaran** (Persetujuan KRS, Presensi, Input Nilai).

### Persetujuan KRS (Pengajaran → Persetujuan KRS)
1. Daftar KRS mahasiswa bimbingan yang **diajukan** muncul paling atas.
2. Klik **Periksa** → lihat daftar MK → **Setujui** atau **Tolak/Revisi** (beri catatan).
3. Mahasiswa menerima notifikasi otomatis.

### Presensi (Pengajaran → Presensi)
1. Pilih kelas yang diampu → **Kelola Presensi**.
2. **+ Pertemuan** (isi pertemuan ke-, tanggal, materi) → QR presensi aktif 3 jam.
3. Klik **Input / QR**:
   - Tampilkan **QR** agar mahasiswa scan untuk hadir mandiri, **atau**
   - Isi status tiap mahasiswa manual (hadir/izin/sakit/alpha) → **Simpan Presensi**. Tombol cepat **Semua Hadir** tersedia.
4. **Rekap kehadiran** otomatis menandai mahasiswa di bawah 75%.

### Input Nilai (Pengajaran → Input Nilai)
1. Pilih kelas → **Kelola Nilai**.
2. **Komponen & Bobot**: definisikan komponen (mis. Tugas 30, UTS 30, UAS 40) — total **wajib 100%** → **Simpan Komponen**.
3. Isi nilai tiap mahasiswa per komponen → **Simpan Nilai**. Nilai akhir & huruf dihitung otomatis.
4. **Kunci Nilai** bila final (tidak bisa diubah lagi).

---

## 🎓 Mahasiswa

Menu: **Akademik Saya** (KRS, Nilai, Keuangan, Wisuda, Surat Online, EDOM).

### Mengisi KRS (Akademik Saya → KRS)
1. **+ Buat KRS** (pilih semester & tahun).
2. **Isi/Edit** → pada daftar jadwal tersedia klik **Ambil** (validasi otomatis: maks 24 SKS, kuota, prasyarat).
3. Hapus MK bila perlu, lalu **Ajukan KRS** ke dosen wali.
4. Setelah **disetujui**, klik **Cetak** untuk KRS PDF. Jika **ditolak**, baca catatan & revisi.

### Presensi via QR
- Scan QR yang ditampilkan dosen → halaman konfirmasi → **Konfirmasi Hadir**. (Harus terdaftar di kelas & QR belum kedaluwarsa.)

### Nilai (Akademik Saya → Nilai)
- Lihat IPK, total SKS, IPS per semester.
- **Cetak KHS** per semester & **Cetak Transkrip** (PDF).

### Keuangan (Akademik Saya → Keuangan)
1. Lihat tagihan + denda (jika telat) + total tunggakan.
2. Klik **Bayar** → pilih metode (VA/transfer/e-wallet) → **Bayar Sekarang** (mode simulasi langsung lunas).
3. Unduh **bukti pembayaran** di riwayat.

### Wisuda (Akademik Saya → Wisuda)
1. Lihat **status syarat kelulusan** (SKS, IPK, bebas tunggakan).
2. Jika memenuhi syarat → pilih periode → **Daftar** (upload dokumen).
3. Setelah diverifikasi staf → **Unduh Ijazah** (PDF + QR verifikasi).

### Surat Online (Akademik Saya → Surat Online)
- **+ Ajukan Surat** (jenis + keperluan) → pantau status → unduh file bila sudah selesai.

### EDOM (Akademik Saya → Evaluasi Dosen)
- Isi kuesioner 5 aspek (skala 1–5) + komentar untuk tiap kelas yang diambil.

---

## 👔 Pimpinan

Menu: **Laporan**.

- **Dashboard**: ringkasan jumlah mahasiswa aktif, lulusan, DO, dan statistik rata-rata IPK per program studi.
- **Laporan → Statistik Akademik**: distribusi nilai, status mahasiswa, rekap per prodi. Filter per prodi/angkatan.
- **Export PDDIKTI** (CSV) untuk pelaporan.

---

## 🔓 Verifikasi Ijazah Publik

Siapa pun (tanpa login) dapat memverifikasi keaslian ijazah dengan memindai QR pada ijazah, atau membuka:
`http://localhost:8000/verifikasi/ijazah/{nomor-ijazah}` → menampilkan validitas + data kelulusan.

---

## Alur Lengkap Satu Semester (contoh)

1. **Staf** menyiapkan prodi, dosen, mahasiswa, mata kuliah, ruang, dan jadwal.
2. **Mahasiswa** mengisi & mengajukan KRS.
3. **Dosen wali** menyetujui KRS.
4. **Dosen** membuat pertemuan & mencatat presensi (manual / QR).
5. **Dosen** menyusun komponen nilai, menginput nilai, lalu mengunci.
6. **Mahasiswa** melihat & mencetak KHS / transkrip.
7. **Staf** menerbitkan tagihan; **mahasiswa** membayar & mengunduh bukti.
8. Di akhir studi: **mahasiswa** mendaftar wisuda → **staf** verifikasi → ijazah digital terbit.
9. **Pimpinan** memantau statistik melalui dashboard & laporan.
