<?php

namespace App\Filament\Resources\BonsEntree\Pages;

use App\Filament\Resources\BonsEntree\BonEntreeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBonsEntree extends ListRecords
{
    protected static string $resource = BonEntreeResource::class;

    protected function getHeaderActions(): array
    {
        return [BonEntreeResource::actionScanner(),CreateAction::make()];
    }
}
