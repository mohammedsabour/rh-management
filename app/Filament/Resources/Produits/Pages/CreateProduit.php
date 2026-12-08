<?php

namespace App\Filament\Resources\Produits\Pages;

use App\Filament\Resources\Produits\ProduitResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProduit extends CreateRecord
{
    protected static string $resource = ProduitResource::class;
    protected ?string $heading = 'Produit';
    protected ?string $subheading = "Le stock initial se saisit avec un bon d'entrée de type  Stock initial.";
    protected static bool $canCreateAnother = false;
}
