<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Pembayaran</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
        h1 { font-size: 16px; margin-bottom: 2px; text-align: center; }
        .sub { text-align: center; color: #666; font-size: 10px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 6px 4px; vertical-align: top; }
        td.label { width: 38%; color: #555; }
        .box { border: 1px solid #ccc; border-radius: 6px; padding: 16px; margin-top: 10px; }
        .total { font-size: 16px; font-weight: bold; }
        .lunas { display: inline-block; margin-top: 14px; padding: 4px 12px; border: 2px solid #16a34a; color: #16a34a; font-weight: bold; border-radius: 6px; }
    </style>
</head>
<body>
    <h1>BUKTI PEMBAYARAN</h1>
    <div class="sub">Sistem Informasi Akademik (SIA)</div>

    <div class="box">
        <table>
            <tr><td class="label">No. Transaksi</td><td>: {{ $pembayaran->transaction_id }}</td></tr>
            <tr><td class="label">Tanggal</td><td>: {{ $pembayaran->paid_at?->format('d-m-Y H:i') }}</td></tr>
            <tr><td class="label">NIM / Nama</td><td>: {{ $mahasiswa->nim }} — {{ $mahasiswa->nama }}</td></tr>
            <tr><td class="label">Jenis Tagihan</td><td>: {{ strtoupper($tagihan->jenis) }} {{ ucfirst($tagihan->semester) }} {{ $tagihan->tahun }}</td></tr>
            <tr><td class="label">Metode</td><td>: {{ strtoupper($pembayaran->metode) }}</td></tr>
            <tr><td class="label">Jumlah Dibayar</td><td class="total">: Rp {{ number_format($pembayaran->jumlah, 0, ',', '.') }}</td></tr>
        </table>
        <div class="lunas">LUNAS</div>
    </div>

    <p style="margin-top:20px;font-size:10px;color:#888;">
        Dokumen ini sah dan dicetak otomatis oleh sistem. Simpan sebagai bukti pembayaran.
    </p>
</body>
</html>
