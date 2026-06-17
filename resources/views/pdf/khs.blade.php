<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>KHS</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 15px; margin-bottom: 2px; text-align: center; }
        .sub { text-align: center; color: #666; font-size: 10px; margin-bottom: 14px; }
        .info td { padding: 2px 4px; }
        table.nilai { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.nilai th, table.nilai td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; }
        table.nilai th { background: #f3f4f6; font-size: 10px; text-transform: uppercase; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <h1>KARTU HASIL STUDI (KHS)</h1>
    <div class="sub">Sistem Informasi Akademik (SIA) &mdash; Semester {{ ucfirst($semester) }} {{ $tahun }}</div>

    <table class="info">
        <tr><td>NIM</td><td>: {{ $mahasiswa->nim }}</td><td>Prodi</td><td>: {{ $mahasiswa->prodi?->nama }}</td></tr>
        <tr><td>Nama</td><td>: {{ $mahasiswa->nama }}</td><td>IPS</td><td>: <strong>{{ number_format($ips, 2) }}</strong></td></tr>
    </table>

    <table class="nilai">
        <thead>
            <tr>
                <th>No</th><th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Nilai</th><th>Huruf</th><th>Mutu</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($nilai as $i => $n)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $n->jadwal?->mataKuliah?->kode }}</td>
                    <td>{{ $n->jadwal?->mataKuliah?->nama }}</td>
                    <td>{{ $n->jadwal?->mataKuliah?->sks }}</td>
                    <td>{{ $n->nilai_akhir !== null ? number_format($n->nilai_akhir, 1) : '-' }}</td>
                    <td>{{ $n->nilai_huruf }}</td>
                    <td>{{ number_format($n->bobot, 1) }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="3" class="right"><strong>Total SKS</strong></td>
                <td><strong>{{ $totalSks }}</strong></td>
                <td colspan="3"></td>
            </tr>
        </tbody>
    </table>
</body>
</html>
