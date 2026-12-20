<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Stock\DemandesPerTime;
use App\Filament\Widgets\Stock\ProductByQuantityChart;
use App\Filament\Widgets\Stock\StockStats;
use App\Models\CategorieProduit;
use App\Models\Produit;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class StockDashboard extends BaseDashboard
{
    use HasPageShield;
    
    use BaseDashboard\Concerns\HasFiltersForm;

    protected static string $routePath = 'StockDashboard';

    protected static ?string $title = 'Stock Dashboard';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 4;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        DatePicker::make('startDate')
                            ->label('Date début')
                            ->maxDate(fn (Get $get) => $get('endDate') ?: now()),
                        DatePicker::make('endDate')
                            ->label('Date fin')
                            ->minDate(fn (Get $get) => $get('startDate') ?: null)
                            ->maxDate(now()),
                        Select::make('productCategory')
                            ->label('Catégorie')
                            ->options(fn (): array => CategorieProduit::pluck('nom', 'id')->all())
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('Produit', [])),
                        Select::make('Produit')
                            ->label('Produits')
                            ->options(function (Get $get): array {
                                $categoryId = $get('productCategory');

                                return Produit::query()
                                    ->when($categoryId, fn ($query) => $query->where('categorie_produit_id', $categoryId))
                                    ->pluck('designation', 'id')
                                    ->all();
                            })
                            ->multiple()
                            ->searchable(),
                    ])
                    ->columns(['md' => 2, 'xl' => 4])
                    ->columnSpanFull(),
            ]);
    }

    public function getWidgets(): array
    {
        return [
            StockStats::class,
            DemandesPerTime::class,
            ProductByQuantityChart::class,
        ];
    }
}