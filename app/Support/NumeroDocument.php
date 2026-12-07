<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Numérotation annuelle des documents : BE-2026-0001, BS-2026-0001, DM-2026-0001…
 */
class NumeroDocument
{
    public static function suivant(string $prefixe, string $table, string $colonne = 'numero'): string
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('La numérotation doit être appelée dans une transaction.');
        }

        DB::select('select pg_advisory_xact_lock(?)', [crc32('numero:' . $table)]);

        $motif = $prefixe . '-' . now()->year . '-';
        $debut = strlen($motif) + 1;

        $dernier = (int) DB::table($table)
            ->where($colonne, 'like', $motif . '%')
            ->selectRaw("max(cast(substring({$colonne} from {$debut}) as integer)) as dernier")
            ->value('dernier');

        return $motif . str_pad((string) ($dernier + 1), 4, '0', STR_PAD_LEFT);
    }
}
