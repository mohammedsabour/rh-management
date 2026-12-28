<?php

namespace App\Filament\Resources\Locations\Pages;

use App\Filament\Resources\Locations\LocationResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateLocation extends CreateRecord
{
    protected static string $resource = LocationResource::class;

    protected static bool $canCreateAnother = false;

    /** Pré-remplissage depuis la liste des équipements (?equipements=1,2,3) : le repeater lit LocationResource::lignesInitiales(). */
    public function mount(): void
    {
        parent::mount();

        if (request()->query('equipements')) {
            Notification::make()->info()
                ->title('Location pré-remplie depuis la liste des équipements')
                ->body('Choisissez le locataire, les dates et le tarif de chaque équipement.')
                ->send();
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['cree_par'] = Auth::id();

        return $data;
    }
}
