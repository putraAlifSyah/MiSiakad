<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Services\AuditLogger;
use App\Services\DendaCalculator;
use App\Services\PaymentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KeuanganController extends Controller
{
    private function mahasiswa(Request $request): Mahasiswa
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda tidak terhubung ke data mahasiswa.');

        return $mahasiswa;
    }

    public function index(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa($request);

        $tagihan = $mahasiswa->tagihan()
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Tagihan $t) => [
                'id' => $t->id,
                'jenis' => $t->jenis,
                'semester' => $t->semester,
                'tahun' => $t->tahun,
                'jumlah' => (float) $t->jumlah,
                'denda' => DendaCalculator::for($t),
                'total' => DendaCalculator::totalTagihan($t),
                'status' => $t->status,
                'due_date' => $t->due_date?->toDateString(),
                'terlambat' => DendaCalculator::for($t) > 0,
            ]);

        $riwayat = Pembayaran::whereHas('tagihan', fn ($q) => $q->where('mahasiswa_id', $mahasiswa->id))
            ->where('status', 'sukses')
            ->with('tagihan:id,jenis,semester,tahun')
            ->orderByDesc('paid_at')
            ->get()
            ->map(fn (Pembayaran $p) => [
                'id' => $p->id,
                'transaction_id' => $p->transaction_id,
                'jumlah' => (float) $p->jumlah,
                'metode' => $p->metode,
                'paid_at' => $p->paid_at?->toDateTimeString(),
                'tagihan' => $p->tagihan?->jenis.' '.$p->tagihan?->semester.' '.$p->tagihan?->tahun,
            ]);

        return Inertia::render('Mahasiswa/Keuangan/Index', [
            'tagihan' => $tagihan,
            'riwayat' => $riwayat,
            'totalTunggakan' => $tagihan->where('status', '!=', 'lunas')->sum('total'),
        ]);
    }

    public function pay(Request $request, Tagihan $tagihan): RedirectResponse
    {
        $mahasiswa = $this->mahasiswa($request);
        abort_if($tagihan->mahasiswa_id !== $mahasiswa->id, 403);

        if ($tagihan->status === 'lunas') {
            return back()->with('error', 'Tagihan ini sudah lunas.');
        }

        $data = $request->validate([
            'metode' => ['required', Rule::in(['va', 'transfer', 'ewallet'])],
        ]);

        // Simulasi sandbox: buat transaksi lalu langsung tandai sukses.
        $pembayaran = PaymentService::createTransaction($tagihan, $data['metode']);
        PaymentService::markSuccess($pembayaran);

        AuditLogger::record('pembayaran.success', $tagihan, ['transaction_id' => $pembayaran->transaction_id]);

        return back()->with('success', 'Pembayaran berhasil (simulasi). Status tagihan diperbarui.');
    }

    public function bukti(Request $request, Pembayaran $pembayaran)
    {
        $mahasiswa = $this->mahasiswa($request);
        $pembayaran->load('tagihan.mahasiswa');
        abort_if($pembayaran->tagihan?->mahasiswa_id !== $mahasiswa->id, 403);
        abort_if($pembayaran->status !== 'sukses', 403, 'Pembayaran belum berhasil.');

        return Pdf::loadView('pdf.bukti-pembayaran', [
            'pembayaran' => $pembayaran,
            'tagihan' => $pembayaran->tagihan,
            'mahasiswa' => $mahasiswa,
        ])->download("bukti-{$pembayaran->transaction_id}.pdf");
    }
}
