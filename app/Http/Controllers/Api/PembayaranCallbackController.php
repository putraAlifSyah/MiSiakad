<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint callback dari payment gateway (Midtrans/Xendit).
 * Untuk produksi: verifikasi signature gateway sebelum memproses.
 */
class PembayaranCallbackController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $data = $request->validate([
            'transaction_id' => ['required', 'string'],
            'status' => ['required', 'in:sukses,gagal'],
        ]);

        $pembayaran = Pembayaran::where('transaction_id', $data['transaction_id'])->first();

        if (! $pembayaran) {
            return response()->json(['message' => 'Transaksi tidak ditemukan.'], 404);
        }

        if ($data['status'] === 'sukses') {
            PaymentService::markSuccess($pembayaran);
        } else {
            $pembayaran->update(['status' => 'gagal']);
        }

        return response()->json(['message' => 'OK']);
    }
}
