<?php

namespace App\Filament\Widgets\Stock;

use App\Filament\Widgets\Stock\Concerns\UsesStockFilters;
use App\Models\MouvementStock;
use App\Models\Produit;
use App\Support\Format;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockStats extends StatsOverviewWidget
{
    use UsesStockFilters;

    /** Nombre de points de chaque mini-courbe (la période est découpée en 12 tranches égales). */
    private const POINTS = 12;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $fin = $this->fin() ?? now();

        // 1) Valeur du stock : instantané, ou reconstitué à la date de fin via le journal.
        if (! $fin->isToday() && $fin->isPast()) {
            $valeurStock = (float) $this->mouvementsQuery(false)->where('created_at', '<=', $fin)->sum('valeur');
            $labelStock = 'Valeur du stock au ' . $fin->format('d/m/Y');
        } else {
            $valeurStock = (float) $this->produitsQuery()->sum(DB::raw('stock_actuel * cump'));
            $labelStock = 'Valeur du stock';
        }
        $nbProduits = $this->produitsQuery()->where('stock_actuel', '>', 0)->count();

        // 2) Entrées de la période
        $typesEntree = ['entree', 'annulation_entree'];
        $entrees = $this->mouvementsQuery()->whereIn('type', $typesEntree);
        $valeurEntrees = (float) (clone $entrees)->sum('valeur');
        $nbEntrees = (clone $entrees)->where('type', 'entree')->count();

        // 3) Consommation de la période (sorties nettes des retours)
        $typesSortie = ['sortie', 'retour'];
        $sorties = $this->mouvementsQuery()->whereIn('type', $typesSortie);
        $valeurSorties = -1 * (float) (clone $sorties)->sum('valeur');
        $unitesSorties = -1 * (int) (clone $sorties)->sum('quantite');

        // 4) À réapprovisionner (instantané, suit catégorie / produits)
        $sous = $this->produitsQuery()->sousSeuil();
        $nbSous = (clone $sous)->count();
        $ruptures = (clone $sous)->where('stock_actuel', 0)->count();

        return [
            Stat::make($labelStock, Format::da($valeurStock))
                ->description("{$nbProduits} produit(s) en stock")
                ->descriptionIcon(Heroicon::OutlinedCube)
                ->chart($this->serieValeurStock())
                ->color('primary'),

            Stat::make('Valeur des entrées', Format::da($valeurEntrees))
                ->description("{$nbEntrees} entrée(s) sur la période")
                ->descriptionIcon(Heroicon::OutlinedArrowDownTray)
                ->chart($this->serieFlux($typesEntree, 'valeur', 1))
                ->color('success'),

            Stat::make('Valeur consommée', Format::da($valeurSorties))
                ->description(Format::nombre($unitesSorties) . ' unité(s) livrée(s) nettes')
                ->descriptionIcon(Heroicon::OutlinedArrowUpTray)
                ->chart($this->serieFlux($typesSortie, 'valeur', -1))
                ->color('warning'),

            Stat::make('À réapprovisionner', $nbSous)
                ->description($nbSous === 0
                    ? 'Aucun produit sous le seuil'
                    : ($ruptures > 0 ? "dont {$ruptures} en rupture" : 'Au seuil d\'alerte ou en dessous'))
                ->descriptionIcon($nbSous > 0 ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedCheckCircle)
                ->chart($this->serieSousSeuil())
                ->color($nbSous === 0 ? 'success' : ($ruptures > 0 ? 'danger' : 'warning')),
        ];
    }

    /** Bornes de la période en timestamps [début, fin]. */
    private function bornes(): array
    {
        return [$this->debut()->getTimestamp(), ($this->fin() ?? now())->getTimestamp()];
    }

    /**
     * Somme d'une colonne des mouvements par tranche (12 tranches égales de la période),
     * en une seule requête (width_bucket). $signe = -1 pour afficher les sorties en positif.
     *
     * @return array<int, float>
     */
    private function serieFlux(array $types, string $colonne, int $signe = 1): array
    {
        [$a, $b] = $this->bornes();

        $lignes = $this->mouvementsQuery()
            ->whereIn('type', $types)
            ->selectRaw(
                "width_bucket(extract(epoch from created_at), ?, ?, ?) as tranche, sum({$colonne}) as v",
                [$a, $b + 1, self::POINTS]
            )
            ->groupBy('tranche')
            ->pluck('v', 'tranche');

        return array_map(
            fn (int $i) => round($signe * (float) ($lignes[$i] ?? 0), 2),
            range(1, self::POINTS)
        );
    }

    /**
     * Valeur du stock à la fin de chaque tranche : solde d'ouverture + cumul des mouvements.
     *
     * @return array<int, float>
     */
    private function serieValeurStock(): array
    {
        $cumul = (float) $this->mouvementsQuery(false)->where('created_at', '<', $this->debut())->sum('valeur');
        $variations = $this->serieFlux(
            ['entree', 'sortie', 'retour', 'ajustement', 'annulation_entree'],
            'valeur'
        );

        return array_map(function (float $v) use (&$cumul) {
            $cumul += $v;

            return round($cumul, 2);
        }, $variations);
    }

    /**
     * Nombre de produits sous le seuil à la fin de chaque tranche,
     * d'après le dernier solde connu de chaque produit (seuil actuel).
     *
     * @return array<int, int>
     */
    private function serieSousSeuil(): array
    {
        [$a, $b] = $this->bornes();
        $points = [];

        for ($i = 1; $i <= self::POINTS; $i++) {
            $t = Carbon::createFromTimestamp($a + intdiv(($b - $a) * $i, self::POINTS));

            $derniers = MouvementStock::query()
                ->selectRaw('DISTINCT ON (produit_id) produit_id, solde_apres')
                ->where('created_at', '<=', $t)
                ->when($this->aUnFiltreProduit(), fn ($q) => $q->whereIn('produit_id', $this->produitsQuery()->select('id')))
                ->orderBy('produit_id')
                ->orderByDesc('created_at')
                ->orderByDesc('id');

            $points[] = Produit::query()
                ->when($this->categorieId(), fn ($q, $c) => $q->where('categorie_produit_id', $c))
                ->when($this->produitIds(), fn ($q, $ids) => $q->whereIn('produits.id', $ids))
                ->joinSub($derniers, 'd', 'd.produit_id', '=', 'produits.id')
                ->where('produits.seuil_alerte', '>', 0)
                ->whereColumn('d.solde_apres', '<=', 'produits.seuil_alerte')
                ->count();
        }

        return $points;
    }
}