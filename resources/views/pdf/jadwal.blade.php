<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Jadwal Kuliah</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        h1 { font-size: 15px; margin-bottom: 2px; }
        .meta { color: #666; margin-bottom: 10px; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; }
        th { background: #f3f4f6; font-size: 9px; text-transform: uppercase; }
        tr:nth-child(even) td { background: #fafafa; }
    </style>
</head>
<body>
    <h1>Jadwal Kuliah</h1>
    <div class="meta">Sistem Informasi Akademik (SIA) &mdash; Total: {{ $jadwal->count() }} jadwal</div>
    <table>
        <thead>
            <tr>
                <th>Hari</th>
                <th>Jam</th>
                <th>Kode</th>
                <th>Mata Kuliah</th>
                <th>SKS</th>
                <th>Kelas</th>
                <th>Dosen</th>
                <th>Ruang</th>
                <th>Smt/Thn</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($jadwal as $j)
                <tr>
                    <td>{{ $hari[$j->hari] ?? $j->hari }}</td>
                    <td>{{ substr($j->jam_mulai, 0, 5) }}-{{ substr($j->jam_selesai, 0, 5) }}</td>
                    <td>{{ $j->mataKuliah?->kode }}</td>
                    <td>{{ $j->mataKuliah?->nama }}</td>
                    <td>{{ $j->mataKuliah?->sks }}</td>
                    <td>{{ $j->kelas }}</td>
                    <td>{{ $j->dosen?->nama ?? '-' }}</td>
                    <td>{{ $j->ruang?->nama ?? '-' }}</td>
                    <td>{{ ucfirst($j->semester) }} {{ $j->tahun }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
