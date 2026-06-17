<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Data Dosen</title>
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
    <h1>Data Dosen</h1>
    <div class="meta">Sistem Informasi Akademik (SIA) &mdash; Total: {{ $dosen->count() }} dosen</div>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>NIDN</th>
                <th>Nama</th>
                <th>Prodi</th>
                <th>Jabatan</th>
                <th>Golongan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($dosen as $i => $d)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $d->nidn }}</td>
                    <td>{{ $d->nama }}</td>
                    <td>{{ $d->prodi?->nama }}</td>
                    <td>{{ $d->jabatan }}</td>
                    <td>{{ $d->golongan }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
