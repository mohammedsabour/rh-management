<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BonSortie extends Model
{
    public const STATUTS = [
        'valide' => 'Validé',
        'annule' => 'Annulé',
    ];

    protected $table = 'bons_sortie';

    protected $fillable = ['numero', 'demande_id', 'date_sortie', 'statut', 'livre_par', 'barcode_value', 'barcode_generated_at'];

    protected function casts(): array
    {
        return ['date_sortie' => 'date', 'annule_le' => 'datetime', 'barcode_generated_at' => 'datetime'];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function livreur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'livre_par');
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(BonSortieLigne::class);
    }

    public function getTotalAttribute(): float
    {
        return round($this->lignes->sum(fn (BonSortieLigne $l) => $l->quantite * (float) $l->cout_unitaire), 2);
    }

    /**
     * Annule le bon
     *
     * @throws RuntimeException
     */
    public function annuler(int $userId, ?string $motif = null): void
    {
        DB::transaction(function () use ($userId, $motif) {
            $bon = self::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($bon->statut !== 'valide') {
                throw new RuntimeException('Ce bon de sortie est déjà annulé.');
            }

            $demande = Demande::whereKey($bon->demande_id)->lockForUpdate()->firstOrFail();
            $lignes = $bon->lignes()->get();
            $produits = Produit::verrouiller($lignes->pluck('produit_id'));

            foreach ($lignes as $ligne) {
                $produits[$ligne->produit_id]->retourner(
                    $ligne->quantite,
                    (float) $ligne->cout_unitaire,
                    $ligne,
                    $userId,
                    trim("Annulation du bon {$bon->numero} " . ($motif ?? '')),
                );

                DemandeLigne::whereKey($ligne->demande_ligne_id)->decrement('quantite_livree', $ligne->quantite);
            }

            $bon->forceFill(['statut' => 'annule', 'annule_par' => $userId, 'annule_le' => now()])->save();

            $demande->recalculerStatut();
        });

        $this->refresh();
    }
}