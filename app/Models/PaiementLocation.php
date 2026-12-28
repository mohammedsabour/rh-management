<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;

class PaiementLocation extends Model
{
    protected $table = 'paiements_location';

    public const MODES = ['especes' => 'Espèces', 'cheque' => 'Chèque', 'virement' => 'Virement'];

    protected $fillable = ['numero', 'location_id', 'montant', 'date_paiement', 'mode', 'reference', 'observations', 'recu_par'];

    protected function casts(): array
    {
        return ['montant' => 'decimal:2', 'date_paiement' => 'date', 'annule_le' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Immuable : seule l'annulation (annule_*, motif) peut modifier un paiement ; jamais de suppression.
        static::updating(function (self $p) {
            $autorises = ['annule_le', 'annule_par', 'motif_annulation', 'updated_at'];
            if (array_diff(array_keys($p->getDirty()), $autorises) !== []) {
                throw new LogicException('Un paiement enregistré ne peut pas être modifié : annulez-le et saisissez-en un nouveau.');
            }
        });
        static::deleting(fn () => throw new LogicException('Un paiement ne se supprime pas : il s\'annule.'));
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function scopeValides(Builder $query): Builder
    {
        return $query->whereNull('annule_le');
    }

    public function getEstAnnuleAttribute(): bool
    {
        return $this->annule_le !== null;
    }

    public function annuler(int $userId, string $motif): void
    {
        if (trim($motif) === '') {
            throw new RuntimeException("Le motif de l'annulation est obligatoire.");
        }

        DB::transaction(function () use ($userId, $motif) {
            $p = static::query()->lockForUpdate()->findOrFail($this->id);
            if ($p->annule_le) {
                throw new RuntimeException('Ce paiement est déjà annulé.');
            }
            $p->update(['annule_le' => now(), 'annule_par' => $userId, 'motif_annulation' => $motif]);
            $this->refresh();
        });
    }
}
