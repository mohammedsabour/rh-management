<?php

namespace App\Filament\Resources\Demandes\Pages;

use App\Filament\Resources\Demandes\DemandeResource;
use App\Models\Demande;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class EditDemande extends EditRecord
{
    protected static string $resource = DemandeResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['lignes'] = $this->getRecord()->lignes
            ->map(fn ($l) => ['produit_id' => $l->produit_id, 'quantite' => $l->quantite_demandee])
            ->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Demande $record */
        try {
            $record->modifier($data, $data['lignes']);
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            $this->halt();
        }

        return $record;
    }
}
