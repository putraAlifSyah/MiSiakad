<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Akademik\JadwalController;
use App\Http\Controllers\Dosen\KrsApprovalController;
use App\Http\Controllers\Dosen\NilaiController;
use App\Http\Controllers\Dosen\PresensiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IjazahVerificationController;
use App\Http\Controllers\Laporan\LaporanController;
use App\Http\Controllers\Mahasiswa\EdomController;
use App\Http\Controllers\Mahasiswa\SuratController as MahasiswaSuratController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\Staf\SuratController as StafSuratController;
use App\Http\Controllers\Keuangan\BeasiswaController;
use App\Http\Controllers\Keuangan\TagihanController;
use App\Http\Controllers\Mahasiswa\KeuanganController;
use App\Http\Controllers\Mahasiswa\KrsController;
use App\Http\Controllers\Mahasiswa\NilaiController as MahasiswaNilaiController;
use App\Http\Controllers\Mahasiswa\PresensiScanController;
use App\Http\Controllers\Mahasiswa\WisudaController as MahasiswaWisudaController;
use App\Http\Controllers\Wisuda\WisudaController;
use App\Http\Controllers\Akademik\JadwalUjianController;
use App\Http\Controllers\Akademik\KurikulumController;
use App\Http\Controllers\Akademik\MahasiswaController;
use App\Http\Controllers\Akademik\MataKuliahController;
use App\Http\Controllers\Master\FakultasController;
use App\Http\Controllers\Master\ProdiController;
use App\Http\Controllers\Master\RuangController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SDM\DosenController;
use App\Http\Controllers\SDM\StafController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'permission:laporan.view'])->prefix('laporan')->name('laporan.')->group(function () {
    Route::get('/', [LaporanController::class, 'index'])->name('index');
    Route::get('pddikti', [LaporanController::class, 'pddikti'])->name('pddikti');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Notifikasi (semua role)
    Route::get('notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
    Route::put('notifikasi/{notification}/read', [NotificationController::class, 'read'])->name('notifikasi.read');
    Route::put('notifikasi/read-all', [NotificationController::class, 'readAll'])->name('notifikasi.read-all');

    // Pengumuman (lihat — semua role)
    Route::get('pengumuman', [PengumumanController::class, 'index'])->name('pengumuman.index');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::put('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
});

// Master data & manajemen mahasiswa (admin + staf akademik)
Route::middleware(['auth', 'role:admin,staf'])->group(function () {
    Route::prefix('master')->name('master.')->group(function () {
        Route::get('fakultas', [FakultasController::class, 'index'])->name('fakultas.index');
        Route::post('fakultas', [FakultasController::class, 'store'])->name('fakultas.store');
        Route::put('fakultas/{fakulta}', [FakultasController::class, 'update'])->name('fakultas.update');
        Route::delete('fakultas/{fakulta}', [FakultasController::class, 'destroy'])->name('fakultas.destroy');

        Route::get('prodi', [ProdiController::class, 'index'])->name('prodi.index');
        Route::post('prodi', [ProdiController::class, 'store'])->name('prodi.store');
        Route::put('prodi/{prodi}', [ProdiController::class, 'update'])->name('prodi.update');
        Route::delete('prodi/{prodi}', [ProdiController::class, 'destroy'])->name('prodi.destroy');

        Route::get('ruang', [RuangController::class, 'index'])->name('ruang.index');
        Route::post('ruang', [RuangController::class, 'store'])->name('ruang.store');
        Route::put('ruang/{ruang}', [RuangController::class, 'update'])->name('ruang.update');
        Route::delete('ruang/{ruang}', [RuangController::class, 'destroy'])->name('ruang.destroy');
    });

    Route::prefix('akademik')->name('akademik.')->group(function () {
        Route::get('mahasiswa/export/csv', [MahasiswaController::class, 'exportCsv'])->name('mahasiswa.export.csv');
        Route::get('mahasiswa/export/pdf', [MahasiswaController::class, 'exportPdf'])->name('mahasiswa.export.pdf');
        Route::resource('mahasiswa', MahasiswaController::class)->except('show');

        Route::resource('mata-kuliah', MataKuliahController::class)
            ->parameters(['mata-kuliah' => 'mataKuliah'])
            ->except('show');

        Route::post('kurikulum/{kurikulum}/mk', [KurikulumController::class, 'attachMk'])->name('kurikulum.mk.attach');
        Route::delete('kurikulum/{kurikulum}/mk/{mataKuliah}', [KurikulumController::class, 'detachMk'])->name('kurikulum.mk.detach');
        Route::resource('kurikulum', KurikulumController::class)->except('create', 'edit');

        Route::get('jadwal/export/pdf', [JadwalController::class, 'exportPdf'])->name('jadwal.export.pdf');
        Route::resource('jadwal', JadwalController::class)->except('show');

        Route::resource('jadwal-ujian', JadwalUjianController::class)
            ->parameters(['jadwal-ujian' => 'jadwalUjian'])
            ->only(['index', 'store', 'update', 'destroy']);
    });

    Route::prefix('sdm')->name('sdm.')->group(function () {
        Route::get('dosen/export/csv', [DosenController::class, 'exportCsv'])->name('dosen.export.csv');
        Route::get('dosen/export/pdf', [DosenController::class, 'exportPdf'])->name('dosen.export.pdf');
        Route::post('dosen/{dosen}/dokumen', [DosenController::class, 'uploadDokumen'])->name('dosen.dokumen.upload');
        Route::delete('dosen/{dosen}/dokumen/{dokumenId}', [DosenController::class, 'deleteDokumen'])->name('dosen.dokumen.delete');
        Route::resource('dosen', DosenController::class)->except('show');

        Route::get('staf/export/csv', [StafController::class, 'exportCsv'])->name('staf.export.csv');
        Route::resource('staf', StafController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    // Keuangan (admin + staf)
    Route::middleware('permission:keuangan.manage')->prefix('keuangan')->name('keuangan.')->group(function () {
        Route::get('tagihan', [TagihanController::class, 'index'])->name('tagihan.index');
        Route::post('tagihan/generate', [TagihanController::class, 'generate'])->name('tagihan.generate');
        Route::delete('tagihan/{tagihan}', [TagihanController::class, 'destroy'])->name('tagihan.destroy');

        Route::get('beasiswa', [BeasiswaController::class, 'index'])->name('beasiswa.index');
        Route::post('beasiswa', [BeasiswaController::class, 'store'])->name('beasiswa.store');
        Route::delete('beasiswa/{beasiswa}', [BeasiswaController::class, 'destroy'])->name('beasiswa.destroy');
    });

    // Wisuda & Kelulusan (admin + staf)
    Route::middleware('permission:wisuda.manage')->prefix('kelola-wisuda')->name('wisuda.')->group(function () {
        Route::get('/', [WisudaController::class, 'index'])->name('index');
        Route::post('/', [WisudaController::class, 'store'])->name('store');
        Route::put('{wisuda}', [WisudaController::class, 'update'])->name('update');
        Route::delete('{wisuda}', [WisudaController::class, 'destroy'])->name('destroy');
        Route::get('{wisuda}/pendaftaran', [WisudaController::class, 'pendaftaran'])->name('pendaftaran');
        Route::put('pendaftaran/{pendaftaran}/verifikasi', [WisudaController::class, 'verifikasi'])->name('verifikasi');
        Route::put('pendaftaran/{pendaftaran}/tolak', [WisudaController::class, 'tolak'])->name('tolak');
    });

    // Pengumuman (kelola — admin/staf)
    Route::prefix('pengumuman')->name('pengumuman.')->group(function () {
        Route::get('kelola', [PengumumanController::class, 'kelola'])->name('kelola');
        Route::post('/', [PengumumanController::class, 'store'])->name('store');
        Route::put('{pengumuman}', [PengumumanController::class, 'update'])->name('update');
        Route::delete('{pengumuman}', [PengumumanController::class, 'destroy'])->name('destroy');
    });

    // Surat (proses — staf/admin)
    Route::get('surat/kelola', [StafSuratController::class, 'index'])->name('surat.kelola');
    Route::post('surat/{surat}/proses', [StafSuratController::class, 'proses'])->name('surat.proses');
});

// KRS Online — mahasiswa
Route::middleware(['auth', 'role:mahasiswa'])->prefix('krs')->name('krs.')->group(function () {
    Route::get('/', [KrsController::class, 'index'])->name('index');
    Route::post('/', [KrsController::class, 'store'])->name('store');
    Route::get('{krs}', [KrsController::class, 'show'])->name('show');
    Route::post('{krs}/detail', [KrsController::class, 'addDetail'])->name('detail.add');
    Route::delete('{krs}/detail/{detailId}', [KrsController::class, 'removeDetail'])->name('detail.remove');
    Route::post('{krs}/submit', [KrsController::class, 'submit'])->name('submit');
    Route::get('{krs}/print', [KrsController::class, 'print'])->name('print');
    Route::delete('{krs}', [KrsController::class, 'destroy'])->name('destroy');
});

// Presensi mandiri via QR — mahasiswa
Route::middleware(['auth', 'role:mahasiswa'])->group(function () {
    Route::get('presensi/scan/{token}', [PresensiScanController::class, 'form'])->name('presensi.scan');
    Route::post('presensi/scan/{token}', [PresensiScanController::class, 'submit'])->name('presensi.scan.submit');

    // Nilai: KHS & transkrip
    Route::get('nilai', [MahasiswaNilaiController::class, 'index'])->name('nilai.index');
    Route::get('nilai/khs/{semester}/{tahun}', [MahasiswaNilaiController::class, 'khs'])->name('nilai.khs');
    Route::get('nilai/transkrip', [MahasiswaNilaiController::class, 'transkrip'])->name('nilai.transkrip');

    // Keuangan: tagihan, bayar, bukti
    Route::get('keuangan', [KeuanganController::class, 'index'])->name('keuangan.index');
    Route::post('keuangan/tagihan/{tagihan}/bayar', [KeuanganController::class, 'pay'])->name('keuangan.pay');
    Route::get('keuangan/pembayaran/{pembayaran}/bukti', [KeuanganController::class, 'bukti'])->name('keuangan.bukti');

    // Wisuda: syarat, daftar, ijazah
    Route::get('wisuda', [MahasiswaWisudaController::class, 'index'])->name('mhs.wisuda.index');
    Route::post('wisuda/{wisuda}/daftar', [MahasiswaWisudaController::class, 'daftar'])->name('mhs.wisuda.daftar');
    Route::get('wisuda/ijazah', [MahasiswaWisudaController::class, 'ijazah'])->name('mhs.wisuda.ijazah');

    // Surat online
    Route::get('surat', [MahasiswaSuratController::class, 'index'])->name('surat.index');
    Route::post('surat', [MahasiswaSuratController::class, 'store'])->name('surat.store');

    // EDOM (evaluasi dosen)
    Route::get('edom', [EdomController::class, 'index'])->name('edom.index');
    Route::post('edom/{jadwal}', [EdomController::class, 'store'])->name('edom.store');
});

// Verifikasi ijazah publik (tanpa login)
Route::get('verifikasi/ijazah/{noIjazah}', [IjazahVerificationController::class, 'show'])
    ->where('noIjazah', '.*')
    ->name('verifikasi.ijazah');

// Persetujuan KRS — dosen wali
Route::middleware(['auth', 'role:dosen'])->prefix('dosen/krs')->name('dosen.krs.')->group(function () {
    Route::get('/', [KrsApprovalController::class, 'index'])->name('index');
    Route::get('{krs}', [KrsApprovalController::class, 'show'])->name('show');
    Route::put('{krs}/approve', [KrsApprovalController::class, 'approve'])->name('approve');
    Route::put('{krs}/reject', [KrsApprovalController::class, 'reject'])->name('reject');
});

// Presensi — dosen
Route::middleware(['auth', 'role:dosen'])->prefix('dosen/presensi')->name('dosen.presensi.')->group(function () {
    Route::get('/', [PresensiController::class, 'index'])->name('index');
    Route::get('jadwal/{jadwal}', [PresensiController::class, 'showJadwal'])->name('jadwal');
    Route::post('jadwal/{jadwal}/pertemuan', [PresensiController::class, 'storePertemuan'])->name('pertemuan.store');
    Route::get('pertemuan/{pertemuan}', [PresensiController::class, 'showPertemuan'])->name('pertemuan.show');
    Route::post('pertemuan/{pertemuan}', [PresensiController::class, 'savePresensi'])->name('pertemuan.save');
    Route::post('pertemuan/{pertemuan}/qr', [PresensiController::class, 'regenerateQr'])->name('pertemuan.qr');
    Route::delete('pertemuan/{pertemuan}', [PresensiController::class, 'destroyPertemuan'])->name('pertemuan.destroy');
});

// Nilai — dosen
Route::middleware(['auth', 'role:dosen'])->prefix('dosen/nilai')->name('dosen.nilai.')->group(function () {
    Route::get('/', [NilaiController::class, 'index'])->name('index');
    Route::get('jadwal/{jadwal}', [NilaiController::class, 'show'])->name('jadwal');
    Route::post('jadwal/{jadwal}/komponen', [NilaiController::class, 'setupKomponen'])->name('komponen');
    Route::post('jadwal/{jadwal}/save', [NilaiController::class, 'save'])->name('save');
    Route::post('jadwal/{jadwal}/lock', [NilaiController::class, 'lock'])->name('lock');
});

require __DIR__.'/auth.php';
