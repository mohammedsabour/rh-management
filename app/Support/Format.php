<?php

namespace App\Support;

class Format
{
    /** 12 345,50 DA */
    public static function da(float|int|null $montant): string
    {
        return number_format((float) $montant, 2, ',', ' ') . ' DA';
    }

    public static function nombre(float|int|null $montant): string
    {
        return number_format((float) $montant, 2, ',', ' ');
    }
}