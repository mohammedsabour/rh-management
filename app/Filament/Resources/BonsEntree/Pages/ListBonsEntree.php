<?php

namespace App\Filament\Resources\BonsEntree\Pages;

use App\Filament\Resources\BonsEntree\BonEntreeResource;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ListBonsEntree extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = BonEntreeResource::class;

    protected function getHeaderActions(): array
    {
        return [BonEntreeResource::actionScanner(),CreateAction::make()->label('Nouvelle entrée')->icon('heroicon-o-document-arrow-up')];
    }

    protected function getHeaderWidgets(): array
    {
        return BonEntreeResource::getWidgets();
    }

    public function getTabs(): array
    {
        return [
            null => Tab::make('All')  
                ->badge(static fn (): int => BonEntreeResource::getModel()::query()->count())
                ->lazyLoadedBadge(),
            'Non validé' => Tab::make()
                ->badge(static fn (): int => BonEntreeResource::getModel()::query()->where('statut', 'brouillon')->count())
                ->badgeColor(BonEntreeResource::couleurStatut('brouillon'))
                ->lazyLoadedBadge()
                ->query(fn ($query) => $query->where('statut', 'brouillon')),
            'Validé' => Tab::make()
                ->badge(static fn (): int => BonEntreeResource::getModel()::query()->where('statut', 'valide')->count())
                ->badgeColor(BonEntreeResource::couleurStatut('valide'))
                ->lazyLoadedBadge()
                ->query(fn ($query) => $query->where('statut', 'valide'))
        ];
    }
}