<?php

namespace App\Filament\Resources\Locataires;

use App\Filament\DemoIconAlias;
use App\Filament\Resources\Locataires\Pages\ManageLocataires;
use App\Models\Locataire;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\Facades\FilamentIcon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;


class LocataireResource extends Resource
{
    protected static ?string $model = Locataire::class;

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return FilamentIcon::resolve(DemoIconAlias::RESOURCES_SHOP_CUSTOMERS_NAVIGATION) ?? Heroicon::OutlinedUserGroup;
    }

    protected static string|UnitEnum|null $navigationGroup = 'Location';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'locataire';

    protected static ?string $pluralModelLabel = 'locataires';

    protected static ?string $recordTitleAttribute = 'nom';

    public static function champs(): array
    {
        return [
            TextInput::make('nom')->label('Nom')->required()->maxLength(255),
            TextInput::make('prenom')->label('Prénom')->required()->maxLength(255),
            TextInput::make('poste')->label('Poste occupé')->maxLength(255),
            TextInput::make('organisme')->label('Organisme / Direction')->required()->maxLength(255),
            TextInput::make('telephone')->label('Téléphone')->tel()->maxLength(30),
            TextInput::make('adresse')->label('Adresse')->maxLength(255),
            Textarea::make('notes')->label('Notes')->rows(2)->columnSpanFull(),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components(self::champs());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('locations'))
            ->defaultSort('nom')
            ->columns([
                TextColumn::make('nom')->label('Nom & prénom')
                    ->state(fn (Locataire $r) => $r->nom_complet)
                    ->searchable(query: fn (Builder $query, string $search) => $query
                        ->where(fn ($q) => $q->where('nom', 'ilike', "%{$search}%")->orWhere('prenom', 'ilike', "%{$search}%")))
                    ->sortable(),
                TextColumn::make('organisme')->label('Organisme / Direction')->searchable()->sortable(),
                TextColumn::make('poste')->label('Poste')->placeholder('—')->toggleable(),
                TextColumn::make('telephone')->label('Téléphone')->placeholder('—')->searchable(),
                TextColumn::make('locations_count')->label('Locations')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageLocataires::route('/')];
    }
}
