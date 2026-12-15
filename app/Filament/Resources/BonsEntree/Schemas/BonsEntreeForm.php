<?php

namespace App\Filament\Resources\BonsEntree\Schemas;

use App\Models\BonEntree;
use App\Models\Produit;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Support\Enums\Alignment;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class BonsEntreeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Select::make('type')->label('Type')
                            ->options(BonEntree::TYPES)->default('reception')->required()->native(false)
                            ->helperText('« Stock initial » : premier chargement de l\'existant (produits sans stock).'),

                        DatePicker::make('date_entree')->label("Date d'entrée")
                            ->default(now())->required()->native(false)->displayFormat('d/m/Y')->maxDate(now()),

                        TextInput::make('reference_document')->label('Référence du document')
                            ->placeholder('N° de BL ou de facture (facultatif)')->maxLength(255),

                        Textarea::make('observations')->label('Observations')->rows(2),

                        Repeater::make('lignes')
                            ->disabled(fn (string $operation, ?BonEntree $record) => $operation === 'edit' && $record && $record->statut !== 'brouillon')
                            ->relationship()
                            ->columnSpanFull()
                            ->addActionLabel('Ajouter un produit')
                            ->minItems(1)
                            ->defaultItems(1)
                            ->columns(3)
                            ->schema([
                                Select::make('produit_id')->label('Produit')
                                    ->options(fn () => Produit::where('actif', true)->orderBy('designation')->get()
                                        ->mapWithKeys(fn (Produit $p) => [$p->id => $p->code . ' — ' . $p->designation . ' (' . $p->unite . ')'])
                                        ->all())
                                    ->searchable()->required()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems(),

                                TextInput::make('quantite')->label('Quantité')
                                    ->numeric()->integer()->minValue(1)->required(),

                                TextInput::make('prix_unitaire')->label('Prix unitaire (DA)')
                                    ->numeric()->minValue(0)->step(0.01)->required(),
                            ])
                            ->addActionAlignment(Alignment::End)
                            ->reorderable(true)
                            ->reorderableWithButtons()
                            ->label('Produits reçus')
                            ->itemLabel('Produit')
                            ->itemNumbers(),
                    ]),
            ]);
    }
}