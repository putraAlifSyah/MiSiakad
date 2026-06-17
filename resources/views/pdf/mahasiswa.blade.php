<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Data Mahasiswa</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 16px; margin-bottom: 2px; }
        .meta { color: #666; margin-bottom: 12px; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; }
        th { background: #f3f4f6; font-size: 10px; text-transform: uppercase; }
        tr:nth-child(even) td { background: #fafafa; }
    </style>
</head>
<body>
    <h1>Data Mahasiswa</h1>
    <div class="meta">Sistem Informasi Akademik (SIA) &mdash; Total: {{ $mahasiswa->count() }} mahasiswa</div>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>NIM</th>
                <th>Nama</th>
                <th>Angkatan</th>
                <th>Prodi</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($mahasiswa as $i => $m)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $m->nim }}</td>
                    <td>{{ $m->nama }}</td>
                    <td>{{ $m->angkatan }}</td>
                    <td>{{ $m->prodi?->nama }}</td>
                    <td>{{ ucfirst($m->status) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
