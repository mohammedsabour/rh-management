<?php

namespace App\Filament\Resources\BonsEntree\Pages;

use App\Filament\Resources\BonsEntree\BonEntreeResource;
use App\Models\Produit;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;


class CreateBonEntree extends CreateRecord
{
    protected static string $resource = BonEntreeResource::class;

    protected ?string $heading = 'Bon d\'entrée';
    protected ?string $subheading = 'le stock ne change qu\'à la validation. Le numéro est attribué à ce moment-là.';

    protected static bool $canCreateAnother = false;

    public function mount(): void
    {
        parent::mount();

        if (request()->query('produits')) {
            Notification::make()
                ->info()
                ->title('Bon d\'entrée pré-rempli depuis la liste des produits')
                ->body('Renseignez les quantités reçues et vérifiez les prix unitaires.')
                ->send();
        }
    }
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['cree_par'] = Auth::id();

        return $data;
    }
}
