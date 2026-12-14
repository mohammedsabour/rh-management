<?php

namespace App\Filament\Resources\Demandes\RelationManagers;

use App\Models\DemandeLigne;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Suivi des quantités : demandé, livré, reste à livrer. Lecture seule. */
class LignesRelationManager extends RelationManager
{
    protected static string $relationship = 'lignes';

    protected static ?string $title = 'Produits demandés';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('produit'))
            ->columns([
                TextColumn::make('produit.designation')->label('Produit')->wrap(),
                TextColumn::make('produit.unite')->label('Unité'),
                TextColumn::make('quantite_demandee')->label('Demandé'),
                TextColumn::make('quantite_livree')->label('Livré')->color('success'),
                TextColumn::make('reste')->label('Reste à livrer')
                    ->state(fn (DemandeLigne $l) => $l->reste_a_livrer)
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'warning' : 'success'),
                TextColumn::make('stock')->label('Stock actuel')
                    ->state(fn (DemandeLigne $l) => $l->produit->stock_actuel),
            ]);
    }
}
