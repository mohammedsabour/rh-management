<?php

namespace App\Filament\Resources\Produits\Widgets;

use App\Support\Format;
use Filament\Support\Icons\Heroicon;
use App\Filament\Resources\Produits\Pages\ListProduits;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProductStats extends BaseWidget
{
    use InteractsWithPageTable;

    protected ?string $pollingInterval = null;

    protected function getTablePage(): string
    {
        return ListProduits::class;
    }

    protected function getStats(): array
    {
        $aReapprovisionner = (clone $this->getPageTableQuery())->reorder()->sousSeuil();
        $nombre = (clone $aReapprovisionner)->count();
        $ruptures = (clone $aReapprovisionner)->where('stock_actuel', 0)->count();
        $ProduitsActive = (clone $this->getPageTableQuery())->where('actif', true)->count();
        $ProduitsInactive = (clone $this->getPageTableQuery())->where('actif', false)->count();
        return [
            Stat::make('Total des produits', $this->getPageTableQuery()->count())
                ->description("{$ProduitsActive} actifs, {$ProduitsInactive} inactifs")
                ->color('info'),
            Stat::make('Inventaire des produits', $this->getPageTableQuery()->sum('stock_actuel')),
            Stat::make('À réapprovisionner', $nombre)
                ->description($nombre === 0
                    ? 'Aucun produit sous le seuil d\'alerte'
                    : ($ruptures > 0 ? "Dont {$ruptures} en rupture" : 'Au seuil d\'alerte ou en dessous'))
                ->descriptionIcon($nombre > 0 ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedCheckCircle)
                ->color($nombre === 0 ? 'success' : ($ruptures > 0 ? 'danger' : 'warning')),
            /* Stat::make('Valeur moyenne', Format::da( (float) (clone $this->getPageTableQuery())
                    ->reorder()
                    ->selectRaw('AVG(stock_actuel * cump) as moyenne')
                    ->value('moyenne')
                ),
            ), */
        ];
    }
}