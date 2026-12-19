<?php

namespace App\Filament\Resources\BonsEntree;

use App\Filament\Resources\BonsEntree\Pages\CreateBonEntree;
use App\Filament\Resources\BonsEntree\Pages\EditBonEntree;
use App\Filament\Resources\BonsEntree\Pages\ListBonsEntree;
use App\Filament\Resources\BonsEntree\Pages\ViewBonEntree;
use App\Filament\Resources\BonsEntree\Schemas\BonsEntreeForm;
use App\Filament\Resources\BonsEntree\Schemas\BonsEntreeInfolist;
use App\Filament\Resources\BonsEntree\Widgets\BonsEntreeStats;
use App\Models\BonEntree;
use App\Support\Format;
use App\Support\CodeBarre;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use UnitEnum;
use BackedEnum;

class BonEntreeResource extends Resource
{
    protected static ?string $model = BonEntree::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ArrowRightEndOnRectangle;

    protected static string|UnitEnum|null $navigationGroup = 'Stock';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = "bon d'entrée";

    protected static ?string $pluralModelLabel = "bons d'entrée";

    protected static ?string $recordTitleAttribute = 'numero';

    public static function form(Schema $schema): Schema
    {
        return BonsEntreeForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BonsEntreeInfolist::configure($schema);
    }

    public static function getWidgets(): array
    {
        return [
            BonsEntreeStats::class,
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['lignes', 'createur']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('numero')->label('N°')->placeholder('Brouillon')->sortable()
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn ($w) => $w
                        ->where('numero', 'ilike', "%{$search}%")
                        ->orWhere('barcode_value', 'ilike', '%' . CodeBarre::nettoyer($search) . '%'))),
                TextColumn::make('type')->label('Type')->badge()
                    ->formatStateUsing(fn ($state) => BonEntree::TYPES[$state] ?? $state)
                    ->color(fn ($state) => $state === 'stock_initial' ? 'info' : 'gray'),
                TextColumn::make('date_entree')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('reference_document')->label('Référence')->searchable()->placeholder('—')->toggleable(),
                TextColumn::make('lignes_count')->label('Produits')->counts('lignes'),
                TextColumn::make('total')->label('Total')
                    ->state(fn (BonEntree $r) => $r->total)
                    ->formatStateUsing(fn ($state) => Format::da($state)),
                TextColumn::make('statut')->label('Statut')->badge()
                    ->formatStateUsing(fn ($state) => BonEntree::STATUTS[$state] ?? $state)
                    ->color(fn ($state) => self::couleurStatut($state)),
                TextColumn::make('createur.nom')->label('Créé par')
                    ->state(fn (BonEntree $r) => $r->createur ? trim($r->createur->prenom . ' ' . $r->createur->nom) : '—')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('statut')->label('Statut')->options(BonEntree::STATUTS),
                SelectFilter::make('type')->label('Type')->options(BonEntree::TYPES),
            ])
            ->recordActions([
                ActionGroup::make([
                    self::actionPdf(),
                    ViewAction::make(),
                    EditAction::make(),
                    self::actionValider(),
                    self::actionAnnuler(),
                    DeleteAction::make(),
                ]),
            ]);
    }

    public static function couleurStatut(?string $statut): string
    {
        return match ($statut) {
            'valide' => 'success',
            'annule' => 'danger',
            default => 'warning',
        };
    }

    public static function actionPdf(): Action
    {
        return Action::make('pdf')
            ->label(fn (BonEntree $record) => $record->est_brouillon ? 'Aperçu PDF (brouillon)' : 'Imprimer le bon')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('info')
            ->url(fn (BonEntree $record) => route('stock.bon-entree.pdf', $record))
            ->openUrlInNewTab();
    }

    public static function actionScanner(): Action
    {
        return Action::make('scanner')
            ->label('Scanner')
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->modalHeading("Scanner un bon d'entrée")
            ->modalDescription('Cliquez dans le champ puis scannez le code-barres du document.')
            ->modalSubmitActionLabel('Ouvrir')
            ->schema([
                TextInput::make('code')->label('Code-barres')->autofocus()->required()
                    ->placeholder('550e8400-e29b-41d4-a716-446655440000'),
            ])
            ->action(function (array $data) {
                $bon = BonEntree::where('barcode_value', CodeBarre::nettoyer($data['code']))->first();

                if (! $bon || ! Gate::allows('view', $bon)) {
                    Notification::make()->danger()->title("Aucun bon d'entrée ne correspond à ce code-barres.")->send();

                    return;
                }

                return redirect(self::getUrl('view', ['record' => $bon]));
            });
    }

    public static function actionValider(): Action
    {
        return Action::make('valider')
            ->label('Valider')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (BonEntree $record) => $record->est_brouillon && Gate::allows('valider', $record))
            ->requiresConfirmation()
            ->modalHeading("Valider le bon d'entrée ?")
            ->modalDescription('Le stock et le CUMP des produits seront mis à jour. Le bon ne sera plus modifiable.')
            ->modalSubmitActionLabel('Oui, valider')
            ->action(function (BonEntree $record) {
                try {
                    $record->valider((int) Auth::id());
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title("Bon {$record->numero} validé")->send();
            });
    }

    public static function actionAnnuler(): Action
    {
        return Action::make('annuler')
            ->label('Annuler le bon')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (BonEntree $record) => $record->statut === 'valide' && Gate::allows('annuler', $record))
            ->modalHeading("Annuler le bon d'entrée ?")
            ->modalDescription("Possible uniquement si aucun autre mouvement n'a eu lieu depuis sur ces produits. Sinon, corrigez par un ajustement.")
            ->modalSubmitActionLabel("Oui, annuler le bon")
            ->schema([
                Textarea::make('motif')->label("Motif de l'annulation")->rows(2)->required(),
            ])
            ->action(function (BonEntree $record, array $data) {
                try {
                    $record->annuler((int) Auth::id(), $data['motif']);
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title("Bon {$record->numero} annulé")->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBonsEntree::route('/'),
            'create' => CreateBonEntree::route('/create'),
            'view' => ViewBonEntree::route('/{record}'),
            'edit' => EditBonEntree::route('/{record}/edit'),
        ];
    }
}