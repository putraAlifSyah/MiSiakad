<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Rencana Studi</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 15px; margin-bottom: 2px; text-align: center; }
        .sub { text-align: center; color: #666; font-size: 10px; margin-bottom: 14px; }
        .info td { padding: 2px 4px; }
        table.mk { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.mk th, table.mk td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; }
        table.mk th { background: #f3f4f6; font-size: 10px; text-transform: uppercase; }
        .ttd { margin-top: 40px; width: 100%; }
        .ttd td { width: 50%; vertical-align: top; font-size: 11px; }
    </style>
</head>
<body>
    <h1>KARTU RENCANA STUDI (KRS)</h1>
    <div class="sub">Sistem Informasi Akademik (SIA)</div>

    <table class="info">
        <tr>
            <td>NIM</td><td>: {{ $mahasiswa->nim }}</td>
            <td>Semester</td><td>: {{ ucfirst($krs->semester) }} {{ $krs->tahun }}</td>
        </tr>
        <tr>
            <td>Nama</td><td>: {{ $mahasiswa->nama }}</td>
            <td>Prodi</td><td>: {{ $mahasiswa->prodi?->nama }}</td>
        </tr>
        <tr>
            <td>Dosen Wali</td><td>: {{ $krs->dosenWali?->nama ?? '-' }}</td>
            <td>Status</td><td>: {{ ucfirst($krs->status) }}</td>
        </tr>
    </table>

    <table class="mk">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Mata Kuliah</th>
                <th>SKS</th>
                <th>Kelas</th>
                <th>Dosen</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($krs->detail as $i => $d)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $d->jadwal?->mataKuliah?->kode }}</td>
                    <td>{{ $d->jadwal?->mataKuliah?->nama }}</td>
                    <td>{{ $d->jadwal?->mataKuliah?->sks }}</td>
                    <td>{{ $d->jadwal?->kelas }}</td>
                    <td>{{ $d->jadwal?->dosen?->nama }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="3" style="text-align:right;font-weight:bold;">Total SKS</td>
                <td colspan="3" style="font-weight:bold;">{{ $totalSks }}</td>
            </tr>
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td>Mahasiswa,<br><br><br>{{ $mahasiswa->nama }}</td>
            <td>Dosen Wali,<br><br><br>{{ $krs->dosenWali?->nama ?? '..................' }}</td>
        </tr>
    </table>
</body>
</html>
