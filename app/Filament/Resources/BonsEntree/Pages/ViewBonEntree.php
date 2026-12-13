<?php

namespace App\Filament\Resources\BonsEntree\Pages;

use App\Filament\Resources\BonsEntree\BonEntreeResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBonEntree extends ViewRecord
{
    protected static string $resource = BonEntreeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            BonEntreeResource::actionPdf(),
            BonEntreeResource::actionValider(),
            BonEntreeResource::actionAnnuler(),
            EditAction::make(),
        ];
    }
}