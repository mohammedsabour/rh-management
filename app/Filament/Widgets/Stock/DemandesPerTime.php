<?php

namespace App\Filament\Widgets\Stock;

use App\Filament\Widgets\Stock\Concerns\UsesStockFilters;
use App\Models\BonSortie;
use App\Models\Demande;
use App\Models\DemandeLigne;
use Filament\Widgets\ChartWidget;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DemandesPerTime extends ChartWidget
{
    use UsesStockFilters;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Demandes';

    protected ?string $pollingInterval = null;

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $debut = $this->debut() ?? now()->subMonths(11)->startOfMonth();
        $fin = $this->fin() ?? now();
        $parJour = abs($debut->diffInDays($fin)) <= 62;

        $toutes = Demande::query()
            ->where('statut', '!=', 'annulee')
            ->when($this->aUnFiltreProduit(), fn (Builder $q) => $q->whereIn(
                'id',
                DemandeLigne::query()
                    ->whereIn('produit_id', $this->produitsQuery()->select('id'))
                    ->select('demande_id')
            ));

        $livrees = (clone $toutes)->whereIn(
            'id',
            BonSortie::query()->where('statut', 'valide')->select('demande_id')
        );

        $serieLivrees = $this->serie($livrees, $debut, $fin, $parJour);
        $serieToutes = $this->serie($toutes, $debut, $fin, $parJour);

        return [
            'datasets' => [
                [
                    'label' => 'Livrées (bon de sortie valide)',
                    'data' => $serieLivrees->map(fn (TrendValue $v) => $v->aggregate)->all(),
                    'borderColor' => '#3b82f6',
                    'backgroundColor' => 'rgba(59,130,246,.15)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
                [
                    'label' => 'Toutes les demandes',
                    'data' => $serieToutes->map(fn (TrendValue $v) => $v->aggregate)->all(),
                    'borderColor' => '#9ca3af',
                    'borderDash' => [5, 5],
                    'backgroundColor' => 'transparent',
                    'tension' => 0.3,
                ],
            ],
            'labels' => $serieLivrees->map(fn (TrendValue $v) => $this->etiquette($v->date, $parJour))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }

    private function serie(Builder $query, Carbon $debut, Carbon $fin, bool $parJour): Collection
    {
        $trend = Trend::query($query)->dateColumn('date_demande')->between(start: $debut, end: $fin);

        return ($parJour ? $trend->perDay() : $trend->perMonth())->count();
    }

    private function etiquette(string $date, bool $parJour): string
    {
        return $parJour
            ? Carbon::parse($date)->format('d/m')
            : Carbon::parse($date . '-01')->translatedFormat('M Y');
    }
}
