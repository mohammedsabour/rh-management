<?php

namespace App\Filament\Resources\Produits\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProduitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('code')->label('Code')->required()->maxLength(50)
                        ->unique(ignoreRecord: true)
                        ->disabled(fn (string $operation) => $operation === 'edit')
                        ->dehydrated(fn (string $operation) => $operation === 'create'),

                TextInput::make('designation')->label('Désignation')->required()->maxLength(255),

                Select::make('categorie_produit_id')->label('Catégorie')
                        ->relationship('categorie', 'nom')->searchable()->preload()->required()
                        ->createOptionForm([TextInput::make('nom')->label('Nom')->required()->unique('categories_produits', 'nom')])
                        ->createOptionModalHeading('Nouvelle catégorie'),

                TextInput::make('unite')->label('Unité')->required()->maxLength(30)
                        ->placeholder('ramette, boîte, pièce…')
                         ->extraInputAttributes([
                                'oninput' => "this.value = this.value.replace(/[0-9]/g, '')",
                        ]),

                TextInput::make('seuil_alerte')->label("Seuil d'alerte")
                        ->helperText('Le produit est signalé « à réapprovisionner » quand le stock atteint ce seuil (0 = pas d\'alerte).')
                        ->numeric()->integer()->minValue(0)->default(0)->required(),

                Toggle::make('actif')->label('Actif')->default(true)->inline(false),
            ]);
    }
}