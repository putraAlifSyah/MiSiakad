<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Tagihan;
use Illuminate\Support\Str;

/**
 * Abstraksi pembayaran. Mode lokal = "simulasi" (langsung sukses),
 * mudah diganti ke Midtrans/Xendit dengan mengganti createTransaction().
 */
class PaymentService
{
    /**
     * Buat transaksi pembayaran (pending) untuk sebuah tagihan.
     * Mengembalikan record Pembayaran dengan transaction_id.
     */
    public static function createTransaction(Tagihan $tagihan, string $metode): Pembayaran
    {
        $total = DendaCalculator::totalTagihan($tagihan);

        // Persist denda saat transaksi dibuat.
        $denda = DendaCalculator::for($tagihan);
        if ($denda > 0 && (float) $tagihan->denda !== $denda) {
            $tagihan->update(['denda' => $denda]);
        }

        return $tagihan->pembayaran()->create([
            'jumlah' => $total,
            'metode' => $metode,
            'transaction_id' => 'SIM-'.strtoupper(Str::random(12)),
            'status' => 'pending',
        ]);
    }

    /**
     * Tandai pembayaran sukses (dipanggil oleh simulasi atau callback gateway).
     */
    public static function markSuccess(Pembayaran $pembayaran): void
    {
        $pembayaran->update(['status' => 'sukses', 'paid_at' => now()]);

        $tagihan = $pembayaran->tagihan;
        $totalDibayar = $tagihan->pembayaran()->where('status', 'sukses')->sum('jumlah');
        $totalTagihan = DendaCalculator::totalTagihan($tagihan);

        $tagihan->update([
            'status' => $totalDibayar >= $totalTagihan ? 'lunas' : 'sebagian',
        ]);
    }
}
