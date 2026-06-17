<?php

namespace App\Services;

use App\Models\Tagihan;
use Illuminate\Support\Carbon;

class DendaCalculator
{
    public const PERSEN = 5; // 5% flat untuk keterlambatan

    /** Hitung denda keterlambatan untuk sebuah tagihan (live). */
    public static function for(Tagihan $tagihan): float
    {
        if ($tagihan->status === 'lunas' || ! $tagihan->due_date) {
            return 0.0;
        }

        $due = $tagihan->due_date instanceof Carbon
            ? $tagihan->due_date
            : Carbon::parse($tagihan->due_date);

        if ($due->isFuture() || $due->isToday()) {
            return 0.0;
        }

        return round((float) $tagihan->jumlah * self::PERSEN / 100, 2);
    }

    /** Total yang harus dibayar = jumlah + denda. */
    public static function totalTagihan(Tagihan $tagihan): float
    {
        return (float) $tagihan->jumlah + self::for($tagihan);
    }
}
