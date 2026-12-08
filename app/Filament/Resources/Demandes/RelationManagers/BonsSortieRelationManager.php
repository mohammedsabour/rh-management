<?php

namespace App\Filament\Resources\Demandes\RelationManagers;

use App\Models\BonSortie;
use App\Support\Format;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/** Livraisons de la demande (bons de sortie), avec annulation d'un bon. */
class BonsSortieRelationManager extends RelationManager
{
    protected static string $relationship = 'bonsSortie';

    protected static ?string $title = 'Bons de sortie';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['lignes.produit', 'livreur']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('numero')->label('N°'),
                TextColumn::make('date_sortie')->label('Date')->date('d/m/Y'),
                TextColumn::make('resume')->label('Produits livrés')->wrap()
                    ->state(fn (BonSortie $b) => $b->lignes
                        ->map(fn ($l) => $l->produit->designation . ' × ' . $l->quantite)->implode(', ')),
                TextColumn::make('total')->label('Valeur')
                    ->state(fn (BonSortie $b) => $b->total)
                    ->formatStateUsing(fn ($state) => Format::da($state)),
                TextColumn::make('statut')->label('Statut')->badge()
                    ->formatStateUsing(fn ($state) => BonSortie::STATUTS[$state] ?? $state)
                    ->color(fn ($state) => $state === 'valide' ? 'success' : 'danger'),
                TextColumn::make('livreur')->label('Livré par')
                    ->state(fn (BonSortie $b) => $b->livreur ? trim($b->livreur->prenom . ' ' . $b->livreur->nom) : '—'),
            ])
            ->recordActions([
                Action::make('annuler')
                    ->label('Annuler le bon')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (BonSortie $record) => $record->statut === 'valide' && Gate::allows('annulerBon', $this->getOwnerRecord()))
                    ->modalHeading('Annuler le bon de sortie ?')
                    ->modalDescription('Les produits reviennent en stock au coût d\'origine et la demande est rouverte.')
                    ->modalSubmitActionLabel('Oui, annuler le bon')
                    ->schema([
                        Textarea::make('motif')->label("Motif de l'annulation")->rows(2)->required(),
                    ])
                    ->action(function (BonSortie $record, array $data) {
                        try {
                            $record->annuler((int) Auth::id(), $data['motif']);
                        } catch (RuntimeException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();

                            return;
                        }

                        Notification::make()->success()->title("Bon {$record->numero} annulé")->send();
                    }),
            ]);
    }
}
