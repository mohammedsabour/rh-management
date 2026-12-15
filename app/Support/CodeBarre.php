<?php

namespace App\Support;

use Illuminate\Support\Str;
use Picqer\Barcode\BarcodeGeneratorPNG;
use Ramsey\Uuid\Uuid;

class CodeBarre
{
    public static function nouveau(): array
    {
        return [
            'barcode_value' => Uuid::uuid4()->toString(),
            'barcode_generated_at' => now(),
        ];
    }

    public static function nettoyer(?string $saisie): string
    {
        return Str::lower(preg_replace('/\s+/', '', (string) $saisie));
    }

    public static function estValide(string $valeur): bool
    {
        return (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $valeur);
    }

    public static function image(?string $valeur): ?string
    {
        if (blank($valeur)) {
            return null;
        }

        $generateur = new BarcodeGeneratorPNG();
        $png = $generateur->getBarcode($valeur, $generateur::TYPE_CODE_128, 3, 70);

        return 'data:image/png;base64,' . base64_encode($png);
    }
}