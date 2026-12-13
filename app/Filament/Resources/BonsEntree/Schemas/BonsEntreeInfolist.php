<?php

namespace App\Filament\Resources\BonsEntree\Schemas;

use App\Filament\Resources\BonsEntree\BonEntreeResource;
use App\Models\BonEntree;
use App\Support\Format;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BonsEntreeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
                    Section::make()->columnSpanFull()->columns(3)->schema([
                        TextEntry::make('numero')->label('N°')->placeholder('Non attribué (brouillon)'),
                        TextEntry::make('type')->label('Type')->formatStateUsing(fn ($state) => BonEntree::TYPES[$state] ?? $state),
                        TextEntry::make('statut')->label('Statut')->badge()
                            ->formatStateUsing(fn ($state) => BonEntree::STATUTS[$state] ?? $state)
                            ->color(fn ($state) => BonEntreeResource::couleurStatut($state)),
                        TextEntry::make('date_entree')->label("Date d'entrée")->date('d/m/Y'),
                        TextEntry::make('reference_document')->label('Référence')->placeholder('—'),
                        TextEntry::make('total')->label('Total')->formatStateUsing(fn ($state) => Format::da($state)),
                        TextEntry::make('observations')->label('Observations')->placeholder('—')->columnSpanFull(),

                        RepeatableEntry::make('lignes')->label('Produits reçus')->columnSpanFull()->columns(4)->schema([
                            TextEntry::make('produit.designation')->label('Produit'),
                            TextEntry::make('quantite')->label('Quantité'),
                            TextEntry::make('prix_unitaire')->label('Prix unitaire')->formatStateUsing(fn ($state) => Format::da($state)),
                            TextEntry::make('montant')->label('Montant')
                                ->state(fn ($record) => Format::da($record->quantite * $record->prix_unitaire)),
                        ]),
                    ]),
                ]);
    }
}