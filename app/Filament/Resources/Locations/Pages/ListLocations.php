<?php

namespace App\Filament\Resources\Locations\Pages;

use App\Filament\Resources\Locations\LocationResource;
use Filament\Actions\CreateAction;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;

class ListLocations extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = LocationResource::class;

    protected function getHeaderActions(): array
    {
        return [LocationResource::actionScanner(), CreateAction::make()->label('Nouvelle location')->icon('heroicon-o-document-plus')];
    }
}
