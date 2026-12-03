<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Dossier de réforme.
 */
class Reforme extends Model
{
    public const STATUTS = [
        'en_cours' => 'En cours',
        'termine' => 'Terminé',
    ];

    protected $fillable = ['nom', 'decision_numero', 'decision_date', 'statut', 'cree_par', 'notes', 'termine_le'];

    protected function casts(): array
    {
        return [
            'decision_date' => 'date',
            'termine_le' => 'datetime',
        ];
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    public function membres(): HasMany
    {
        return $this->hasMany(ReformeMembre::class);
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(ReformeEquipement::class);
    }

    public function getEstTermineAttribute(): bool
    {
        return $this->statut === 'termine';
    }

    public function estPresident(int $userId): bool
    {
        return $this->membres()->where('user_id', $userId)->where('role', 'president')->exists();
    }

    public function aPourMembre(int $userId): bool
    {
        return $this->membres()->where('user_id', $userId)->exists();
    }

    public static function equipementsEligibles(): Builder
    {
        $dejaSoumis = ReformeEquipement::whereHas('reforme', fn ($q) => $q->where('statut', 'en_cours'))
            ->whereNull('decision')
            ->select('equipement_id');

        return Equipement::query()
            ->where('etat', 'hors_service')
            ->whereIn('statut', ['en_stock', 'en_maintenance'])
            ->whereNotIn('id', $dejaSoumis);
    }

    public function cloturer(): void
    {
        DB::transaction(function () {
            $dossier = self::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($dossier->statut !== 'en_cours') {
                throw new RuntimeException('Ce dossier est déjà clôturé.');
            }

            if ($dossier->lignes()->count() === 0) {
                throw new RuntimeException('Le dossier ne contient aucun équipement.');
            }

            if (($n = $dossier->lignes()->whereNull('decision')->count()) > 0) {
                throw new RuntimeException("{$n} équipement(s) sont encore sans décision : impossible de clôturer le dossier.");
            }

            $dossier->update(['statut' => 'termine', 'termine_le' => now()]);
        });

        $this->refresh();
    }
}