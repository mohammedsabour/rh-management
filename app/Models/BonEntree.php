<?php

namespace App\Models;

use App\Support\NumeroDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BonEntree extends Model
{
    public const STATUTS = [
        'brouillon' => 'Brouillon',
        'valide' => 'Validé',
        'annule' => 'Annulé',
    ];

    public const TYPES = [
        'reception' => 'Réception',
        'stock_initial' => 'Stock initial',
    ];

    protected $table = 'bons_entree';

    protected $fillable = ['type', 'date_entree', 'reference_document', 'observations', 'statut', 'cree_par'];

    protected function casts(): array
    {
        return ['date_entree' => 'date', 'valide_le' => 'datetime', 'annule_le' => 'datetime'];
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(BonEntreeLigne::class);
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    public function getEstBrouillonAttribute(): bool
    {
        return $this->statut === 'brouillon';
    }

    public function getTotalAttribute(): float
    {
        return round($this->lignes->sum(fn (BonEntreeLigne $l) => $l->quantite * (float) $l->prix_unitaire), 2);
    }

    /**
     * Valide le bon : pour chaque ligne, recalcul du CUMP, augmentation du stock et mouvement « entrée ».
     *
     * @throws RuntimeException
     */
    public function valider(int $userId): void
    {
        DB::transaction(function () use ($userId) {
            $bon = self::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($bon->statut !== 'brouillon') {
                throw new RuntimeException('Seul un bon en brouillon peut être validé.');
            }

            $lignes = $bon->lignes()->get();

            if ($lignes->isEmpty()) {
                throw new RuntimeException('Le bon ne contient aucune ligne.');
            }

            $produits = Produit::verrouiller($lignes->pluck('produit_id'));
            $initial = $bon->type === 'stock_initial';

            foreach ($lignes as $ligne) {
                $produit = $produits[$ligne->produit_id];

                if (! $produit->actif) {
                    throw new RuntimeException("Le produit « {$produit->designation} » est désactivé.");
                }

                if ($initial && $produit->stock_actuel > 0) {
                    throw new RuntimeException("« {$produit->designation} » a déjà du stock : le stock initial n'est plus possible pour ce produit.");
                }
            }

            $numero = NumeroDocument::suivant('BE', 'bons_entree');

            foreach ($lignes as $ligne) {
                $produits[$ligne->produit_id]->entrer(
                    $ligne->quantite,
                    (float) $ligne->prix_unitaire,
                    $ligne,
                    $userId,
                    $initial ? 'Stock initial' : "Bon d'entrée {$numero}",
                );
            }

            $bon->forceFill([
                'numero' => $numero,
                'statut' => 'valide',
                'valide_par' => $userId,
                'valide_le' => now(),
            ])->save();
        });

        $this->refresh();
    }

    /**
     * Annule un bon validé, uniquement si chacune de ses entrées est le dernier mouvement de son produit.
     *
     * @throws RuntimeException
     */
    public function annuler(int $userId, ?string $motif = null): void
    {
        DB::transaction(function () use ($userId, $motif) {
            $bon = self::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($bon->statut !== 'valide') {
                throw new RuntimeException('Seul un bon validé peut être annulé.');
            }

            $lignes = $bon->lignes()->get();
            $produits = Produit::verrouiller($lignes->pluck('produit_id'));

            foreach ($lignes as $ligne) {
                $original = MouvementStock::where('source_type', $ligne->getMorphClass())
                    ->where('source_id', $ligne->id)
                    ->where('type', MouvementStock::ENTREE)
                    ->firstOrFail();

                $produits[$ligne->produit_id]->annulerEntree(
                    $original,
                    $ligne,
                    $userId,
                    trim("Annulation du bon {$bon->numero} " . ($motif ?? '')),
                );
            }

            $bon->forceFill(['statut' => 'annule', 'annule_par' => $userId, 'annule_le' => now()])->save();
        });

        $this->refresh();
    }
}