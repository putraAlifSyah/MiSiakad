<?php

namespace App\Services;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

class QrGenerator
{
    /** Hasilkan QR sebagai data URI PNG (untuk disematkan di PDF/HTML). */
    public static function dataUri(string $data, int $size = 150): string
    {
        $writer = new PngWriter();
        $qrCode = new QrCode(data: $data, size: $size, margin: 5);

        return $writer->write($qrCode)->getDataUri();
    }
}
