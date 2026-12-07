<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;

class Produit extends Model
{
    protected $table = 'produits';
    protected $fillable = ['code', 'designation', 'categorie_produit_id', 'unite', 'seuil_alerte', 'actif'];

    protected function casts(): array
    {
        return [
            'seuil_alerte' => 'integer',
            'stock_actuel' => 'integer',
            'cump' => 'float',
            'actif' => 'boolean',
        ];
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(CategorieProduit::class, 'categorie_produit_id');
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementStock::class);
    }

    public function getValeurStockAttribute(): float
    {
        return round($this->stock_actuel * $this->cump, 2);
    }

    public function getEstSousSeuilAttribute(): bool
    {
        return $this->seuil_alerte > 0 && $this->stock_actuel <= $this->seuil_alerte;
    }

    /** Produits à réapprovisionner. */
    public function scopeSousSeuil(Builder $query): Builder
    {
        return $query->where('seuil_alerte', '>', 0)->whereColumn('stock_actuel', '<=', 'seuil_alerte');
    }

    /**
     * Verrouille plusieurs produits dans l'ordre des identifiants.
     *
     * @return Collection<int, Produit> indexée par id
     */
    public static function verrouiller(iterable $ids): Collection
    {
        $ids = collect($ids)->unique()->sort()->values();

        $produits = static::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        if ($produits->count() !== $ids->count()) {
            throw new RuntimeException('Un des produits est introuvable.');
        }

        return $produits;
    }

    /* ===================== Opérations de stock  ===================== */

    public function entrer(int $quantite, float $prixUnitaire, ?Model $source = null, ?int $userId = null, ?string $motif = null, string $type = MouvementStock::ENTREE): MouvementStock
    {
        $this->garantirTransaction();

        if ($quantite <= 0) {
            throw new RuntimeException('La quantité doit être strictement positive.');
        }
        if ($prixUnitaire < 0) {
            throw new RuntimeException('Le prix unitaire ne peut pas être négatif.');
        }

        $nouveauStock = $this->stock_actuel + $quantite;
        $nouveauCump = round(($this->stock_actuel * $this->cump + $quantite * $prixUnitaire) / $nouveauStock, 4);

        return $this->appliquer($type, $quantite, $prixUnitaire, $nouveauCump, $source, $userId, $motif);
    }

    public function sortir(int $quantite, ?Model $source = null, ?int $userId = null, ?string $motif = null, string $type = MouvementStock::SORTIE): MouvementStock
    {
        $this->garantirTransaction();

        if ($quantite <= 0) {
            throw new RuntimeException('La quantité doit être strictement positive.');
        }
        if ($quantite > $this->stock_actuel) {
            throw new RuntimeException("Stock insuffisant pour « {$this->designation} » : {$this->stock_actuel} disponible(s), {$quantite} demandé(s).");
        }

        return $this->appliquer($type, -$quantite, $this->cump, null, $source, $userId, $motif);
    }

    /** Retour en stock */
    public function retourner(int $quantite, float $coutOrigine, ?Model $source = null, ?int $userId = null, ?string $motif = null): MouvementStock
    {
        return $this->entrer($quantite, $coutOrigine, $source, $userId, $motif, MouvementStock::RETOUR);
    }

    /**
     * Annule une entrée : uniquement si elle est le DERNIER mouvement du produit, ce qui rétablit exactement
     * le stock et le CUMP d'avant. Sinon, corriger par un ajustement.
     */
    public function annulerEntree(MouvementStock $original, ?Model $source = null, ?int $userId = null, ?string $motif = null): MouvementStock
    {
        $this->garantirTransaction();

        if ($original->produit_id !== $this->id || $original->type !== MouvementStock::ENTREE) {
            throw new LogicException("Ce mouvement n'est pas une entrée de ce produit.");
        }

        if ((int) $this->mouvements()->max('id') !== $original->id) {
            throw new RuntimeException("Annulation impossible : « {$this->designation} » a eu des mouvements après cette entrée. Corrigez par un ajustement.");
        }

        return $this->appliquer(MouvementStock::ANNULATION_ENTREE, -$original->quantite, $original->cout_unitaire, $original->cump_avant, $source, $userId, $motif);
    }

    public static function ajusterQuantite(int $produitId, int $quantiteReelle, string $motif, int $userId): MouvementStock
    {
        if ($quantiteReelle < 0) {
            throw new RuntimeException('La quantité réelle ne peut pas être négative.');
        }
        if (trim($motif) === '') {
            throw new RuntimeException("Le motif de l'ajustement est obligatoire.");
        }

        return DB::transaction(function () use ($produitId, $quantiteReelle, $motif, $userId) {
            $produit = static::verrouiller([$produitId])->first();
            $ecart = $quantiteReelle - $produit->stock_actuel;

            if ($ecart === 0) {
                throw new RuntimeException('Aucun écart : la quantité saisie est déjà celle du stock.');
            }

            return $ecart > 0
                ? $produit->entrer($ecart, $produit->cump, null, $userId, $motif, MouvementStock::AJUSTEMENT)
                : $produit->sortir(-$ecart, null, $userId, $motif, MouvementStock::AJUSTEMENT);
        });
    }

    /* ===================== Interne ===================== */

    private function appliquer(string $type, int $delta, float $cout, ?float $nouveauCump, ?Model $source, ?int $userId, ?string $motif): MouvementStock
    {
        $nouveauStock = $this->stock_actuel + $delta;

        if ($nouveauStock < 0) {
            throw new RuntimeException("Le stock de « {$this->designation} » ne peut pas devenir négatif.");
        }

        $cumpAvant = (float) $this->cump;
        $cumpApres = $nouveauCump ?? $cumpAvant;

        $this->forceFill(['stock_actuel' => $nouveauStock, 'cump' => $cumpApres])->save();

        return MouvementStock::create([
            'produit_id' => $this->id,
            'type' => $type,
            'quantite' => $delta,
            'cout_unitaire' => $cout,
            'valeur' => round($delta * $cout, 2),
            'solde_apres' => $nouveauStock,
            'cump_avant' => $cumpAvant,
            'cump_apres' => $cumpApres,
            'source_type' => $source?->getMorphClass(),
            'source_id' => $source?->getKey(),
            'user_id' => $userId,
            'motif' => $motif,
        ]);
    }

    private function garantirTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('Les opérations de stock doivent être exécutées dans une transaction, sur un produit verrouillé.');
        }
    }
}
