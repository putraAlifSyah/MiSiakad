<?php

namespace App\Services;

class PredikatCalculator
{
    public static function predikat(float $ipk): string
    {
        return match (true) {
            $ipk >= 3.51 => 'Cum Laude',
            $ipk >= 3.01 => 'Sangat Memuaskan',
            $ipk >= 2.76 => 'Memuaskan',
            default => 'Cukup',
        };
    }
}
