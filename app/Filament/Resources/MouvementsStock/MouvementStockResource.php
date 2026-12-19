<?php

namespace App\Filament\Resources\MouvementsStock;

use App\Filament\Resources\MouvementsStock\Pages\ListMouvementsStock;
use App\Models\MouvementStock;
use App\Support\Format;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Illuminate\Support\Carbon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Journal global des mouvements de stock : lecture seule. */
class MouvementStockResource extends Resource
{
    protected static ?string $model = MouvementStock::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Stock';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'mouvement de stock';

    protected static ?string $pluralModelLabel = 'journal des mouvements';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['produit', 'utilisateur']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('produit.designation')->label('Produit')->searchable()->wrap(),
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
                TextColumn::make('valeur')->label('Valeur')->formatStateUsing(fn ($state) => Format::da($state)),
                TextColumn::make('solde_apres')->label('Solde'),
                TextColumn::make('motif')->label('Motif')->wrap()->placeholder('—'),
                TextColumn::make('utilisateur.nom')->label('Par')
                    ->state(fn (MouvementStock $m) => $m->utilisateur ? trim($m->utilisateur->prenom . ' ' . $m->utilisateur->nom) : '—')
                    ->toggleable(),
            ])

            ->filters([
                SelectFilter::make('type')->label('Type')->options(MouvementStock::TYPES),
                SelectFilter::make('produit_id')->label('Produit')->relationship('produit', 'designation')->searchable()->preload(),
                Filter::make('periode')->label('Période')
                    ->schema([
                        DatePicker::make('du')
                            ->label('Du')
                            ->minDate(now()->subYears(100))
                            ->maxDate(now()),
                        DatePicker::make('au')
                            ->label('Au')
                            ->live()
                            ->minDate(fn (callable $get) => $get('du')
                                ? \Carbon\Carbon::parse($get('du'))
                                : null)
                            ->maxDate(now()),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['du'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['au'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d)))
                    ->indicateUsing(function (array $data): array {
                        $indicateurs = [];

                        if ($data['du'] ?? null) {
                            $indicateurs[] = Indicator::make('Du ' . Carbon::parse($data['du'])->format('d/m/Y'))
                                ->removeField('du');
                        }
                        if ($data['au'] ?? null) {
                            $indicateurs[] = Indicator::make('Au ' . Carbon::parse($data['au'])->format('d/m/Y'))
                                ->removeField('au');
                        }

                        return $indicateurs;
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListMouvementsStock::route('/')];
    }
}
