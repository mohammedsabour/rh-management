<?php

namespace App\Filament\Resources\Locations\RelationManagers;

use App\Models\PaiementLocation;
use App\Support\Format;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use RuntimeException;

/** Paiements de la location : consultation, reçu, annulation avec motif. L'encaissement se fait depuis la location. */
class PaiementsRelationManager extends RelationManager
{
    protected static string $relationship = 'paiements';

    protected static ?string $title = 'Paiements';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('view', $ownerRecord);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('location'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('numero')->label('Reçu N°'),
                TextColumn::make('date_paiement')->label('Date')->date('d/m/Y'),
                TextColumn::make('montant')->label('Montant')
                    ->formatStateUsing(fn ($state) => Format::da($state))
                    ->color(fn (PaiementLocation $p) => $p->est_annule ? 'gray' : null)
                    ->extraAttributes(fn (PaiementLocation $p) => $p->est_annule ? ['style' => 'text-decoration: line-through'] : []),
                TextColumn::make('mode')->label('Mode')
                    ->formatStateUsing(fn ($state) => PaiementLocation::MODES[$state] ?? $state),
                TextColumn::make('reference')->label('Référence')->placeholder('—'),
                TextColumn::make('statut')->label('Statut')->badge()
                    ->state(fn (PaiementLocation $p) => $p->est_annule ? 'Annulé' : 'Valide')
                    ->color(fn ($state) => $state === 'Annulé' ? 'danger' : 'success')
                    ->description(fn (PaiementLocation $p) => $p->motif_annulation),
            ])
            ->recordActions([
                Action::make('recu')
                    ->label('Reçu')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->visible(fn (PaiementLocation $p) => ! $p->est_annule && Route::has('locations.recu.pdf'))
                    ->url(fn (PaiementLocation $p) => route('locations.recu.pdf', $p))
                    ->openUrlInNewTab(),

                Action::make('annuler')
                    ->label('Annuler')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (PaiementLocation $p) => ! $p->est_annule && Gate::allows('encaisser', $p->location))
                    ->modalHeading('Annuler ce paiement ?')
                    ->modalDescription('Le paiement reste visible dans l\'historique, barré, et le reste à payer est recalculé.')
                    ->schema([Textarea::make('motif')->label('Motif')->rows(2)->required()])
                    ->action(function (PaiementLocation $record, array $data) {
                        try {
                            $record->annuler((int) Auth::id(), $data['motif']);
                        } catch (RuntimeException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();

                            return;
                        }

                        Notification::make()->success()->title('Paiement annulé')->send();
                    }),
            ]);
    }
}
