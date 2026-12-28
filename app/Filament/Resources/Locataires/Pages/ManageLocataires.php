<?php

namespace App\Filament\Resources\Locataires\Pages;

use App\Filament\Resources\Locataires\LocataireResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageLocataires extends ManageRecords
{
    protected static string $resource = LocataireResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouveau Locataire')->icon('heroicon-o-user-plus')];
    }
}