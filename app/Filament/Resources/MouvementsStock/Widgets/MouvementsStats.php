<?php

namespace App\Filament\Resources\MouvementsStock\Widgets;

use App\Filament\Resources\MouvementsStock\Pages\ListMouvementsStock;
use App\Models\MouvementStock;
use App\Support\Format;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Database\Eloquent\Builder;

class MouvementsStats extends BaseWidget
{
    use InteractsWithPageTable;

    protected ?string $pollingInterval = null;

    protected function getTablePage(): string
    {
        return ListMouvementsStock::class;
    }

    private function mouvements(): Builder
    {
        $ids = (clone $this->getPageTableQuery())
            ->reorder()
            ->setEagerLoads([])
            ->select('mouvements_stock.id');

        return MouvementStock::query()->whereIn('mouvements_stock.id', $ids);
    }

    protected function getStats(): array
    {
        $fin = now();
        $debut = $fin->copy()->subMonths(11)->startOfMonth();   // 12 mois glissants

        $sommeParMois = fn (Builder $requete): array => Trend::query($requete)
            ->dateColumn('created_at')
            ->between(start: $debut, end: $fin)
            ->perMonth()
            ->sum('valeur')
            ->map(fn (TrendValue $v) => round((float) $v->aggregate, 2))
            ->toArray();

        $courbeEntrees = $sommeParMois($this->mouvements()->where('valeur', '>', 0));
        $courbeSorties = array_map('abs', $sommeParMois($this->mouvements()->where('valeur', '<', 0)));
        $courbeNette = array_map(fn ($e, $s) => round($e - $s, 2), $courbeEntrees, $courbeSorties);

        $entrees = $this->mouvements()->where('valeur', '>', 0);
        $sorties = $this->mouvements()->where('valeur', '<', 0);

        $valeurEntrees = (float) (clone $entrees)->sum('valeur');
        $valeurSorties = abs((float) (clone $sorties)->sum('valeur'));
        $nette = round($valeurEntrees - $valeurSorties, 2);

        $nbEntrees = (clone $entrees)->count();
        $nbSorties = (clone $sorties)->count();

        return [
            Stat::make('Valeur des entrées', Format::da($valeurEntrees))
                ->description($nbEntrees . ' mouvement(s) d\'entrée')
                ->chart($courbeEntrees)
                ->color('success'),

            Stat::make('Valeur des sorties', Format::da($valeurSorties))
                ->description($nbSorties . ' mouvement(s) de sortie')
                ->chart($courbeSorties)
                ->color('warning'),

            Stat::make('Variation nette', ($nette > 0 ? '+ ' : '') . Format::da($nette))
                ->description('Entrées − sorties')
                ->descriptionIcon($nette >= 0 ? Heroicon::OutlinedArrowTrendingUp : Heroicon::OutlinedArrowTrendingDown)
                ->chart($courbeNette)
                ->color($nette >= 0 ? 'success' : 'danger'),
        ];
    }
}
