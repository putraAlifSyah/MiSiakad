<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Ijazah</title>
    <style>
        body { font-family: DejaVu Sans, serif; color: #1a1a1a; }
        .frame { border: 4px double #1e3a8a; padding: 30px 50px; height: 480px; position: relative; }
        h1 { text-align: center; font-size: 26px; letter-spacing: 2px; color: #1e3a8a; margin: 0; }
        .univ { text-align: center; font-size: 13px; color: #555; margin-bottom: 22px; }
        .body { text-align: center; font-size: 13px; line-height: 1.8; }
        .nama { font-size: 22px; font-weight: bold; margin: 8px 0; text-transform: uppercase; }
        .detail { margin-top: 6px; font-size: 13px; }
        .predikat { margin-top: 10px; font-size: 15px; font-weight: bold; color: #1e3a8a; }
        .footer { position: absolute; bottom: 20px; left: 50px; right: 50px; }
        .qr { position: absolute; bottom: 20px; right: 50px; text-align: center; font-size: 8px; color: #666; }
        .noijz { position: absolute; top: 30px; right: 50px; font-size: 10px; color: #555; }
    </style>
</head>
<body>
    <div class="frame">
        <div class="noijz">No: {{ $kelulusan->no_ijazah }}</div>
        <h1>IJAZAH</h1>
        <div class="univ">Sistem Informasi Akademik (SIA) &mdash; {{ $mahasiswa->prodi?->fakultas?->nama }}</div>

        <div class="body">
            Dengan ini menyatakan bahwa:
            <div class="nama">{{ $mahasiswa->nama }}</div>
            NIM {{ $mahasiswa->nim }}
            <div class="detail">
                telah menyelesaikan seluruh kewajiban akademik pada Program Studi
                <strong>{{ $mahasiswa->prodi?->nama }}</strong> ({{ $mahasiswa->prodi?->jenjang }})
            </div>
            <div class="detail">
                IPK <strong>{{ number_format($kelulusan->ipk_akhir, 2) }}</strong> &middot;
                {{ $kelulusan->total_sks }} SKS &middot;
                Lulus {{ \Illuminate\Support\Carbon::parse($kelulusan->tanggal_lulus)->format('d F Y') }}
            </div>
            <div class="predikat">Predikat: {{ $kelulusan->predikat }}</div>
        </div>

        <div class="footer" style="width: 60%;">
            <div style="font-size: 11px;">Dikeluarkan secara digital dan dapat diverifikasi melalui QR di samping.</div>
        </div>

        <div class="qr">
            <img src="{{ $qr }}" width="110" height="110" alt="QR"><br>
            Scan untuk verifikasi
        </div>
    </div>
</body>
</html>
