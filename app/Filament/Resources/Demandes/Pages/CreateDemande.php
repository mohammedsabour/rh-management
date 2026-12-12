<?php

namespace App\Filament\Resources\Demandes\Pages;

use App\Filament\Resources\Demandes\DemandeResource;
use App\Models\Demande;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class CreateDemande extends CreateRecord
{
    protected static string $resource = DemandeResource::class;

    protected ?string $heading = 'Demande de produits';
    protected ?string $subheading = "Le stock n'est pas réservé : il baisse à chaque livraison.";

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return Demande::creer(
                (int) $data['beneficiaire_id'],
                $data['lignes'],
                (int) Auth::id(),
                $data['observations'] ?? null,
                $data['date_demande'] ?? null,
            );
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            $this->halt();
        }
    }
}