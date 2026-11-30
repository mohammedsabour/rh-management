<?php

namespace App\Filament\Resources\Reformes\RelationManagers;

use App\Models\Equipement;
use App\Models\ReformeEquipement;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LignesRelationManager extends RelationManager
{
    protected static string $relationship = 'lignes';

    protected static ?string $title = 'Équipements du dossier';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['equipement.categorie', 'decideur']))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('equipement.numero_inventaire')->label("N° d'inventaire")->searchable(),
                TextColumn::make('equipement.designation')->label('Désignation')->wrap(),
                TextColumn::make('equipement.etat')->label('État')
                    ->formatStateUsing(fn (?string $state) => Equipement::ETATS[$state] ?? $state),
                TextColumn::make('equipement.statut')->label('Statut')->badge()
                    ->formatStateUsing(fn (?string $state) => Equipement::STATUTS[$state] ?? $state),
                TextColumn::make('decision')->label('Décision de la commission')->badge()
                    ->placeholder('En attente')
                    ->formatStateUsing(fn (?string $state) => ReformeEquipement::DECISIONS[$state] ?? $state)
                    ->color(fn (?string $state) => match ($state) {
                        'reforme' => 'success',
                        'refuse' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('remarque')->label('Remarque')->placeholder('—')->wrap(),
                TextColumn::make('decide_le')->label('Le')->dateTime('d/m/Y H:i')->placeholder('—'),
            ]);
    }
}
