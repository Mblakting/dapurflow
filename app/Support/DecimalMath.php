<?php

namespace App\Support;

class DecimalMath
{
    // Kombinasikan pembagian presisi dan penambahan setengah-satuan agar pembulatan dua desimal konsisten.
    public static function percentage(string $numerator, string $denominator): string
    {
        if (bccomp($denominator, '0', 12) <= 0) {
            return '0.00';
        }

        $percentage = bcmul(bcdiv($numerator, $denominator, 12), '100', 12);
        $adjustment = bccomp($percentage, '0', 12) < 0 ? '-0.005' : '0.005';

        return bcadd($percentage, $adjustment, 2);
    }
}
