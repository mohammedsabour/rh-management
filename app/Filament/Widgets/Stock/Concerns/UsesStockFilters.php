<?php

namespace App\Filament\Widgets\Stock\Concerns;

use App\Models\MouvementStock;
use App\Models\Produit;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Lit les filtres du StockDashboard (startDate, endDate, productCategory, Produit)
 * et fournit des requêtes déjà filtrées, communes aux 3 widgets.
 */
trait UsesStockFilters
{
    use InteractsWithPageFilters;

    protected function debut(): Carbon
    {
        $d = $this->pageFilters['startDate'] ?? null;

        // Par défaut : une année glissante
        return ($d ? Carbon::parse($d) : now()->subYear())->startOfDay();
    }

    protected function fin(): ?Carbon
    {
        $d = $this->pageFilters['endDate'] ?? null;

        return $d ? Carbon::parse($d)->endOfDay() : null;
    }

    protected function categorieId(): ?int
    {
        $c = $this->pageFilters['productCategory'] ?? null;

        return $c ? (int) $c : null;
    }

    /** @return array<int> */
    protected function produitIds(): array
    {
        return array_values(array_filter(Arr::wrap($this->pageFilters['Produit'] ?? [])));
    }

    protected function aUnFiltreProduit(): bool
    {
        return $this->categorieId() !== null || $this->produitIds() !== [];
    }

    /** Produits filtrés par catégorie / sélection (instantané, sans dates). */
    protected function produitsQuery(): Builder
    {
        return Produit::query()
            ->when($this->categorieId(), fn (Builder $q, $c) => $q->where('categorie_produit_id', $c))
            ->when($this->produitIds(), fn (Builder $q, $ids) => $q->whereIn('id', $ids));
    }

    /** Mouvements filtrés par produits, et par période si $periode = true. */
    protected function mouvementsQuery(bool $periode = true): Builder
    {
        return MouvementStock::query()
            ->when(
                $this->aUnFiltreProduit(),
                fn (Builder $q) => $q->whereIn('produit_id', $this->produitsQuery()->select('id'))
            )
            ->when($periode && $this->debut(), fn (Builder $q) => $q->where('created_at', '>=', $this->debut()))
            ->when($periode && $this->fin(), fn (Builder $q) => $q->where('created_at', '<=', $this->fin()));
    }
}
