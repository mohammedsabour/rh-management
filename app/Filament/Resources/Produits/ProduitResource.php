<?php

namespace App\Filament\Resources\Produits;

use App\Filament\DemoIconAlias;
use App\Filament\Resources\Produits\Pages\CreateProduit;
use App\Filament\Resources\Produits\Pages\EditProduit;
use App\Filament\Resources\Produits\Pages\ListProduits;
use App\Filament\Resources\Produits\Pages\ViewProduit;
use App\Filament\Resources\Produits\Schemas\ProduitForm;
use App\Filament\Resources\Produits\Widgets\ProductStats;
use App\Filament\Resources\Produits\RelationManagers\MouvementsRelationManager;
use App\Models\Produit;
use App\Models\BonEntree;
use App\Filament\Resources\BonsEntree\BonEntreeResource;
use App\Support\Format;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Filament\Support\Facades\FilamentIcon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use UnitEnum;
use Illuminate\Contracts\Support\Htmlable;

class ProduitResource extends Resource
{
    protected static ?string $model = Produit::class;

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_CATEGORIES_NAVIGATION) ?? Heroicon::OutlinedTag;
    }

    protected static string|UnitEnum|null $navigationGroup = 'Stock';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'produit';

    protected static ?string $recordTitleAttribute = 'designation';

    public static function getWidgets(): array
    {
        return [
            ProductStats::class,
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return ProduitForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->columnSpanFull()->schema([
                TextEntry::make('code')->label('Code'),
                TextEntry::make('designation')->label('Désignation'),
                TextEntry::make('categorie.nom')->label('Catégorie'),
                TextEntry::make('unite')->label('Unité'),
                TextEntry::make('seuil_alerte')->label("Seuil d'alerte"),
                TextEntry::make('actif')->label('Actif')->formatStateUsing(fn ($state) => $state ? 'Oui' : 'Non'),
                TextEntry::make('stock_actuel')->label('Stock actuel')->badge()
                    ->color(fn (Produit $r) => $r->est_sous_seuil ? 'danger' : 'success'),
                TextEntry::make('cump')->label('CUMP')->formatStateUsing(fn ($state) => Format::da($state)),
                TextEntry::make('valeur_stock')->label('Valeur du stock')->formatStateUsing(fn ($state) => Format::da($state)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('categorie'))
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('designation')->label('Désignation')->searchable()->wrap(),
                TextColumn::make('categorie.nom')->label('Catégorie')->sortable(),
                TextColumn::make('stock_actuel')->label('Stock')->sortable()->badge()
                    ->color(fn (Produit $r) => $r->est_sous_seuil ? 'danger' : 'success')
                    ->suffix(fn (Produit $r) => ' ' . $r->unite),
                TextColumn::make('seuil_alerte')->label('Seuil')->toggleable(),
                TextColumn::make('cump')->label('CUMP')->sortable()
                    ->formatStateUsing(fn ($state) => Format::da($state)),
                TextColumn::make('valeur_stock')->label('Valeur du stock')
                    ->state(fn (Produit $r) => $r->valeur_stock)
                    ->formatStateUsing(fn ($state) => Format::da($state))
                    ->summarize(Summarizer::make()->label('Total')
                        ->using(fn ($query) => (float) $query->sum(DB::raw('stock_actuel * cump')))
                        ->formatStateUsing(fn ($state) => Format::da($state))),
                TextColumn::make('actif')->label('Actif')->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Actif' : 'Inactif')
                    ->color(fn ($state) => $state ? 'success' : 'gray')->toggleable(),
            ])
            ->defaultSort('designation')
            ->filters([
                Filter::make('a_reapprovisionner')->label('À réapprovisionner')
                    ->query(fn (Builder $query) => $query->sousSeuil()),
                SelectFilter::make('categorie_produit_id')->label('Catégorie')
                    ->relationship('categorie', 'nom'),
                TernaryFilter::make('actif')->label('Actif'),
            ])
            ->recordActions([
                ActionGroup::make([
                    self::actionReapprovisionner(),
                    ViewAction::make(),
                    EditAction::make(),
                    self::actionAjuster(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::bulkReapprovisionner(),
                ]),
            ])
            ->recordClasses(fn (Produit $record) => match (true) {
                $record->stock_actuel === 0 && $record->seuil_alerte > 0 => 'ligne-rupture',
                $record->est_sous_seuil => 'ligne-sous-seuil',
                default => null,
            });
            
    }

    public static function actionReapprovisionner(): Action
    {
        return Action::make('reapprovisionner')
            ->label('Réapprovisionner')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('danger')
            ->visible(fn (Produit $record) => $record->actif
                && $record->est_sous_seuil
                && Gate::allows('create', BonEntree::class))
            ->url(fn (Produit $record) => BonEntreeResource::getUrl('create', ['produits' => (string) $record->id]));
    }

    public static function bulkReapprovisionner(): BulkAction
    {
        return BulkAction::make('reapprovisionner_selection')
            ->label("Créer un bon d'entrée")
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->visible(fn () => Gate::allows('create', BonEntree::class))
            ->action(function (Collection $records, $livewire) {
                $ids = $records->where('actif', true)->pluck('id');

                if ($ids->isEmpty()) {
                    Notification::make()->warning()->title('Aucun produit actif dans la sélection')->send();

                    return;
                }

                $livewire->redirect(BonEntreeResource::getUrl('create', ['produits' => $ids->implode(',')]));
            });
    }

    public static function actionAjuster(): Action
    {
        return Action::make('ajuster')
            ->label('Ajuster le stock')
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->color('warning')
            ->visible(fn (Produit $record) => Gate::allows('ajuster', $record))
            ->modalHeading(fn (Produit $record) => 'Ajuster le stock : « ' . $record->designation . ' »')
            ->modalDescription(fn (Produit $record) => 'Stock actuel : ' . $record->stock_actuel . ' ' . $record->unite . '. L\'écart sera enregistré dans le journal des mouvements, au CUMP courant.')
            ->modalSubmitActionLabel('Enregistrer l\'ajustement')
            ->schema(fn (Produit $record) => [
                TextInput::make('quantite_reelle')->label('Quantité réelle comptée')
                    ->numeric()->integer()->minValue(0)->required()->default($record->stock_actuel),
                Textarea::make('motif')->label('Motif')->rows(2)->required()
                    ->placeholder('Ex. écart constaté lors du comptage du 06/12/2026'),
            ])
            ->action(function (Produit $record, array $data) {
                try {
                    Produit::ajusterQuantite($record->id, (int) $data['quantite_reelle'], $data['motif'], (int) Auth::id());
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Stock ajusté')->send();
            });
    }

    public static function getRelations(): array
    {
        return [MouvementsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProduits::route('/'),
            'create' => CreateProduit::route('/create'),
            'view' => ViewProduit::route('/{record}'),
            'edit' => EditProduit::route('/{record}/edit'),
        ];
    }
}
