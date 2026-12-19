<?php

namespace App\Filament\Widgets\Stock;

use App\Filament\Widgets\Stock\Concerns\UsesStockFilters;
use App\Models\Produit;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductByQuantityChart extends ChartWidget
{
    use UsesStockFilters;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 3;

    protected ?string $heading = 'Produits les plus consommés';

    protected ?string $pollingInterval = null;

    public ?string $filter = '10';

    protected function getFilters(): ?array
    {
        return ['5' => 'Top 5', '10' => 'Top 10', '20' => 'Top 20'];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $lignes = $this->mouvementsQuery()
            ->whereIn('type', ['sortie', 'retour'])
            ->select('produit_id', DB::raw('-SUM(quantite) as total'))
            ->groupBy('produit_id')
            ->havingRaw('-SUM(quantite) > 0')
            ->orderByDesc('total')
            ->limit((int) ($this->filter ?: 10))
            ->get();

        $noms = Produit::query()
            ->whereIn('id', $lignes->pluck('produit_id'))
            ->pluck('designation', 'id');

        return [
            'datasets' => [[
                'label' => 'Quantité',
                'data' => $lignes->map(fn ($l) => (int) $l->total)->all(),
                'backgroundColor' => '#3b82f6',
                'borderRadius' => 4,
            ]],
            'labels' => $lignes->map(fn ($l) => Str::limit($noms[$l->produit_id] ?? '#' . $l->produit_id, 32))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',   // x = quantité, y = produits
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
        ];
    }
}