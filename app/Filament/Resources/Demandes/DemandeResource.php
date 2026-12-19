<?php

namespace App\Filament\Resources\Demandes;

use App\Filament\Resources\Demandes\Pages\CreateDemande;
use App\Filament\Resources\Demandes\Pages\EditDemande;
use App\Filament\Resources\Demandes\Pages\ListDemandes;
use App\Filament\Resources\Demandes\Pages\ViewDemande;
use App\Filament\Resources\Demandes\Widgets\DemandesStats;
use App\Filament\Resources\Demandes\RelationManagers\BonsSortieRelationManager;
use App\Filament\Resources\Demandes\RelationManagers\LignesRelationManager;
use App\Models\Demande;
use App\Models\DemandeLigne;
use App\Models\User;
use App\Support\CodeBarre;
use App\Filament\Resources\Demandes\Schemas\DemandeForm;
use App\Filament\Resources\Demandes\Schemas\DemandeInfolist;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use UnitEnum;

class DemandeResource extends Resource
{
    protected static ?string $model = Demande::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Stock';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'demande';

    protected static ?string $recordTitleAttribute = 'numero';

    public static function form(Schema $schema): Schema
    {
        return DemandeForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DemandeInfolist::configure($schema);
    }

    public static function getWidgets(): array
    {
        return [
            DemandesStats::class,
        ];
    }

    public static function nomUtilisateur(?User $u): string
    {
        return $u ? trim($u->prenom . ' ' . $u->nom) : '—';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['beneficiaire', 'createur']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('numero')->label('N°')->sortable()
                    ->searchable(query: function (Builder $query, string $search) {
                        $code = CodeBarre::nettoyer($search);

                        return $query->where(fn ($w) => $w
                            ->where('numero', 'ilike', "%{$search}%")
                            ->orWhere('barcode_value', 'ilike', "%{$code}%")
                            ->orWhereHas('bonsSortie', fn ($b) => $b
                                ->where('numero', 'ilike', "%{$search}%")
                                ->orWhere('barcode_value', 'ilike', "%{$code}%")));
                    }),
                TextColumn::make('beneficiaire')->label('Bénéficiaire')
                    ->state(fn (Demande $r) => self::nomUtilisateur($r->beneficiaire))
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('beneficiaire',
                        fn ($b) => $b->where('nom', 'ilike', "%{$search}%")->orWhere('prenom', 'ilike', "%{$search}%"))),
                TextColumn::make('date_demande')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('lignes_count')->label('Produits')->counts('lignes'),
                TextColumn::make('statut')->label('Statut')->badge()
                    ->formatStateUsing(fn ($state) => Demande::STATUTS[$state] ?? $state)
                    ->color(fn ($state) => self::couleurStatut($state)),
                TextColumn::make('createur')->label('Saisie par')
                    ->state(fn (Demande $r) => self::nomUtilisateur($r->createur))->toggleable(),
            ])
            ->filters([
                SelectFilter::make('statut')->label('Statut')->options(Demande::STATUTS),
            ])
            ->recordActions([
                ActionGroup::make([
                    self::actionLivrer(),
                    self::actionPdf(),
                    ViewAction::make(),
                    EditAction::make(),
                ]),
            ]);
    }

    public static function couleurStatut(?string $statut): string
    {
        return match ($statut) {
            'non_delivree' => 'warning',
            'partiellement_livree' => 'info',
            'livree' => 'success',
            'annulee' => 'danger',
            default => 'gray',
        };
    }

    public static function actionPdf(): Action
    {
        return Action::make('pdf')
            ->label('Imprimer')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('info')
            ->url(fn (Demande $record) => route('stock.demande.pdf', $record))
            ->openUrlInNewTab();
    }

    public static function actionScanner(): Action
    {
        return Action::make('scanner')
            ->label('Scanner')
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->modalHeading('Scanner un document')
            ->modalDescription("Cliquez dans le champ puis scannez le code-barres de la demande ou du bon de sortie.")
            ->modalSubmitActionLabel('Ouvrir')
            ->schema([
                TextInput::make('code')->label('Code-barres')->autofocus()->required()
                    ->placeholder('550e8400-e29b-41d4-a716-446655440000'),
            ])
            ->action(function (array $data) {
                $code = CodeBarre::nettoyer($data['code']);

                $demande = Demande::where('barcode_value', $code)->first()
                    ?? Demande::whereHas('bonsSortie', fn ($b) => $b->where('barcode_value', $code))->first();

                if (! $demande || ! Gate::allows('view', $demande)) {
                    Notification::make()->danger()->title('Aucune demande ne correspond à ce code-barres.')->send();

                    return;
                }

                return redirect(self::getUrl('view', ['record' => $demande]));
            });
    }

    /** Livraison totale ou partielle : un bon de sortie est créé, le stock baisse au CUMP du moment. */
    public static function actionLivrer(): Action
    {
        return Action::make('livrer')
            ->label('Livrer')
            ->icon(Heroicon::OutlinedTruck)
            ->color('success')
            ->visible(fn (Demande $record) => $record->peut_etre_livree && Gate::allows('livrer', $record))
            ->modalHeading(fn (Demande $record) => "Livrer la demande {$record->numero}")
            ->modalDescription('Saisissez les quantités remises maintenant (0 pour ne rien livrer sur une ligne). Chaque livraison crée un bon de sortie.')
            ->modalSubmitActionLabel('Valider la livraison')
            ->schema(fn (Demande $record) => $record->lignes()->with('produit')->get()
                ->filter(fn (DemandeLigne $l) => $l->reste_a_livrer > 0)
                ->map(function (DemandeLigne $l) {
                    $max = min($l->reste_a_livrer, $l->produit->stock_actuel);

                    return TextInput::make('qte_' . $l->id)
                        ->label($l->produit->designation . ' (' . $l->produit->unite . ')')
                        ->helperText("Reste à livrer : {$l->reste_a_livrer} — Stock disponible : {$l->produit->stock_actuel}")
                        ->numeric()->integer()->minValue(0)->maxValue($max)->default($max)->required();
                })
                ->values()->all())
            ->action(function (Demande $record, array $data) {
                $quantites = [];

                foreach ($data as $cle => $quantite) {
                    if (str_starts_with($cle, 'qte_')) {
                        $quantites[(int) substr($cle, 4)] = (int) $quantite;
                    }
                }

                try {
                    $bon = $record->livrer($quantites, (int) Auth::id());
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()
                    ->title("Bon de sortie {$bon->numero} créé")
                    ->body('Statut de la demande : ' . Demande::STATUTS[$record->statut])
                    ->send();
            });
    }

    /** Abandonne le reste d'une demande partiellement livrée. */
    public static function actionCloturer(): Action
    {
        return Action::make('cloturer')
            ->label('Clôturer la demande')
            ->icon(Heroicon::OutlinedLockClosed)
            ->color('gray')
            ->visible(fn (Demande $record) => $record->statut === 'partiellement_livree' && Gate::allows('cloturer', $record))
            ->requiresConfirmation()
            ->modalHeading('Clôturer la demande ?')
            ->modalDescription('Le reste non livré est abandonné : plus aucune livraison ne sera possible sur cette demande.')
            ->modalSubmitActionLabel('Oui, clôturer')
            ->action(function (Demande $record) {
                try {
                    $record->cloturer();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Demande clôturée')->send();
            });
    }

    /** Annule une demande sans aucune livraison. */
    public static function actionAnnuler(): Action
    {
        return Action::make('annuler')
            ->label('Annuler la demande')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Demande $record) => $record->statut === 'non_delivree' && Gate::allows('annuler', $record))
            ->requiresConfirmation()
            ->modalHeading('Annuler la demande ?')
            ->modalDescription("Possible uniquement si aucune livraison n'a eu lieu.")
            ->modalSubmitActionLabel('Oui, annuler')
            ->action(function (Demande $record) {
                try {
                    $record->annuler();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Demande annulée')->send();
            });
    }

    public static function getRelations(): array
    {
        return [LignesRelationManager::class, BonsSortieRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDemandes::route('/'),
            'create' => CreateDemande::route('/create'),
            'view' => ViewDemande::route('/{record}'),
            'edit' => EditDemande::route('/{record}/edit'),
        ];
    }
}