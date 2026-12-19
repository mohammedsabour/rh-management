<?php

namespace App\Filament\Resources\BonsEntree\Widgets;

use App\Filament\Resources\BonsEntree\Pages\ListBonsEntree;
use App\Models\BonEntree;
use App\Models\BonEntreeLigne;
use App\Support\Format;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Database\Eloquent\Builder;

class BonsEntreeStats extends BaseWidget
{
    use InteractsWithPageTable;

    protected ?string $pollingInterval = null;

    protected function getTablePage(): string
    {
        return ListBonsEntree::class;
    }

    private function bons(): Builder
    {
        $ids = (clone $this->getPageTableQuery())
            ->reorder()
            ->setEagerLoads([])
            ->select('bons_entree.id');

        return BonEntree::query()->whereIn('bons_entree.id', $ids);
    }

    protected function getStats(): array
    {
        $fin = now();
        $debut = $fin->copy()->subMonths(11)->startOfMonth();

        $parMois = fn (Builder $requete): array => Trend::query($requete)
            ->dateColumn('date_entree')
            ->between(start: $debut, end: $fin)
            ->perMonth()
            ->count()
            ->map(fn (TrendValue $v) => $v->aggregate)
            ->toArray();

        $total = $this->bons()->count();
        $nombreValides = $this->bons()->where('statut', 'valide')->count();

        $valeurBon = BonEntreeLigne::query()
            ->selectRaw('coalesce(sum(bon_entree_lignes.quantite * bon_entree_lignes.prix_unitaire), 0)')
            ->whereColumn('bon_entree_lignes.bon_entree_id', 'bons_entree.id');

        $valides = $this->bons()
            ->where('statut', 'valide')
            ->select('bons_entree.date_entree')
            ->selectSub($valeurBon, 'valeur')
            ->get();

        $moyenne = $valides->isEmpty() ? 0.0 : (float) $valides->avg(fn ($b) => (float) $b->valeur);
        $valeurTotale = (float) $valides->sum(fn ($b) => (float) $b->valeur);

        $moyennesParMois = $valides
            ->groupBy(fn ($b) => $b->date_entree->format('Y-m'))
            ->map(fn ($g) => round((float) $g->avg(fn ($b) => (float) $b->valeur), 2));

        $courbeMoyenne = [];
        for ($mois = $debut->copy(); $mois->lessThanOrEqualTo($fin); $mois->addMonthNoOverflow()) {
            $courbeMoyenne[] = $moyennesParMois->get($mois->format('Y-m'), 0);
        }

        return [
            Stat::make("Bons d'entrée", $total)
                ->description('12 derniers mois')
                ->chart($parMois($this->bons()))
                ->color('primary'),

            Stat::make('Bons validés', $nombreValides)
                ->description($total > 0 ? round($nombreValides / $total * 100) . " % des bons" : '—')
                ->chart($parMois($this->bons()->where('statut', 'valide')))
                ->color('success'),

            Stat::make('Valeur moyenne des bons validés', Format::da($moyenne))
                ->description("Valeur totale entrée : " . Format::da($valeurTotale))
                ->chart($courbeMoyenne)
                ->color('info'),
        ];
    }
}