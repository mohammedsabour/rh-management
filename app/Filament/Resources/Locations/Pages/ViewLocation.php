<?php

namespace App\Filament\Resources\Locations\Pages;

use App\Filament\Resources\Locations\LocationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewLocation extends ViewRecord
{
    protected static string $resource = LocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocationResource::actionPdf(),
            LocationResource::actionRemettre(),
            LocationResource::actionRetour(),
            LocationResource::actionEncaisser(),
            LocationResource::actionAnnuler(),
            EditAction::make(),
        ];
    }
}
