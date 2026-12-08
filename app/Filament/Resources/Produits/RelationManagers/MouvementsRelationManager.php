<?php

namespace App\Filament\Resources\Produits\RelationManagers;

use App\Models\MouvementStock;
use App\Support\Format;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Historique du produit : journal des mouvements, en lecture seule. */
class MouvementsRelationManager extends RelationManager
{
    protected static string $relationship = 'mouvements';

    protected static ?string $title = 'Historique des mouvements';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('utilisateur'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('type')->label('Type')->badge()
                    ->formatStateUsing(fn (string $state) => MouvementStock::TYPES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'entree', 'retour' => 'success',
                        'sortie' => 'warning',
                        'annulation_entree' => 'danger',
                        default => 'info',
                    }),
                TextColumn::make('quantite')->label('Quantité')
                    ->formatStateUsing(fn (int $state) => ($state > 0 ? '+' : '') . $state)
                    ->color(fn (int $state) => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('cout_unitaire')->label('Coût unitaire')->formatStateUsing(fn ($state) => Format::da($state)),
                TextColumn::make('valeur')->label('Valeur')->formatStateUsing(fn ($state) => Format::da($state)),
                TextColumn::make('solde_apres')->label('Solde'),
                TextColumn::make('cump_apres')->label('CUMP après')->formatStateUsing(fn ($state) => Format::da($state))->toggleable(),
                TextColumn::make('motif')->label('Motif')->wrap()->placeholder('—'),
                TextColumn::make('utilisateur.nom')->label('Par')
                    ->state(fn (MouvementStock $m) => $m->utilisateur ? trim($m->utilisateur->prenom . ' ' . $m->utilisateur->nom) : '—')
                    ->toggleable(),
            ]);
    }
}
