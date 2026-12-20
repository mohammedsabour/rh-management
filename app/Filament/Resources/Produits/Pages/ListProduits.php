<?php

namespace App\Filament\Resources\Produits\Pages;

use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\Produits\ProduitResource;
use App\Models\Produit;
use Filament\Actions\CreateAction;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ListProduits extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = ProduitResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Ajouter un produit')->icon('heroicon-o-plus')];
    }

    protected function getHeaderWidgets(): array
    {
        return ProduitResource::getWidgets();
    }

    public function getTabs(): array
    {
        return [
            null => Tab::make('All')  
                ->badge(static fn (): int => Produit::query()->count())
                ->lazyLoadedBadge(),
            'À réapprovisionner' => Tab::make()
                ->badge(static fn (): int => Produit::query()->sousSeuil()->count())
                ->badgeColor('danger')
                ->lazyLoadedBadge()
                ->query(fn ($query) => $query->sousSeuil()),
        ];
    }
}
