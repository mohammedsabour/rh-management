<?php

namespace App\Filament\Resources\Demandes\Schemas;

use App\Models\Produit;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class DemandeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('beneficiaire_id')->label('Bénéficiaire')
                        ->options(fn () => User::where('is_active', true)->orderBy('nom')->get()
                            ->mapWithKeys(fn (User $u) => [$u->id => trim($u->prenom . ' ' . $u->nom)])
                            ->all())
                        ->searchable()
                        ->required(),

                    DatePicker::make('date_demande')->label('Date de la demande')
                        ->default(now())->required()->native(false)->displayFormat('d/m/Y')->maxDate(now()),

                    Textarea::make('observations')->label('Observations')->rows(2)->columnSpanFull(),

                    Repeater::make('lignes')
                        ->label('Produit demandé')
                        ->columnSpanFull()
                        ->addActionLabel('Ajouter un produit')
                        ->minItems(1)
                        ->defaultItems(1)
                        ->columns(2)
                        ->schema([
                            Select::make('produit_id')->label('Produit')
                                ->options(fn () => Produit::where('actif', true)->orderBy('designation')->get()
                                    ->mapWithKeys(fn (Produit $p) => [$p->id => $p->designation . ' (stock : ' . $p->stock_actuel . ' ' . $p->unite . ')'])
                                    ->all())
                                ->searchable()->required()
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems(),

                            TextInput::make('quantite')->label('Quantité demandée')
                                ->numeric()->integer()->minValue(1)->required(),
                        ])
                        ->addActionAlignment(Alignment::End)
                        ->reorderable(true)
                        ->reorderableWithButtons()
                        ->itemLabel('Produit')
                        ->itemNumbers(),
                ]),
        ]);
    }
}