<?php

namespace App\Filament\Resources\Demandes\Pages;

use App\Filament\Resources\Demandes\DemandeResource;
use App\Models\Demande;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ListDemandes extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = DemandeResource::class;

    protected function getHeaderActions(): array
    {
        return [DemandeResource::actionScanner(), CreateAction::make()->label('Nouvelle demande')->icon('heroicon-o-document-plus')];
    }

    protected function getHeaderWidgets(): array
    {
        return DemandeResource::getWidgets();
    }

    public function getTabs(): array
    {
        return [
            null => Tab::make('All')  
                ->badge(static fn (): int => Demande::query()->count())
                ->lazyLoadedBadge(),
            'Non livrée' => Tab::make()
                ->badge(static fn (): int => Demande::query()->where('statut', 'non_delivree')->count())
                ->badgeColor(DemandeResource::couleurStatut('non_delivree'))
                ->lazyLoadedBadge()
                ->query(fn ($query) => $query->where('statut', 'non_delivree')),
            'Livrée' => Tab::make()
                ->badge(static fn (): int => Demande::query()->where('statut', 'livree')->count())
                ->badgeColor(DemandeResource::couleurStatut('livree'))
                ->lazyLoadedBadge()
                ->query(fn ($query) => $query->where('statut', 'livree')),
            'Partiellement livrée' => Tab::make()
                ->badge(static fn (): int => Demande::query()->where('statut', 'partiellement_livree')->count())
                ->badgeColor(DemandeResource::couleurStatut('partiellement_livree'))
                ->lazyLoadedBadge()
                ->query(fn ($query) => $query->where('statut', 'partiellement_livree')),
            'Annulée' => Tab::make()
                ->badge(static fn (): int => Demande::query()->where('statut', 'annulee')->count())
                ->badgeColor(DemandeResource::couleurStatut('annulee'))
                ->lazyLoadedBadge()
                ->query(fn ($query) => $query->where('statut', 'annulee')),
        ];
    }
}
