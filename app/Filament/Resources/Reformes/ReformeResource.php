<?php

namespace App\Filament\Resources\Reformes;

use App\Filament\Resources\Reformes\Pages\CreateReforme;
use App\Filament\Resources\Reformes\Pages\ListReformes;
use App\Filament\Resources\Reformes\Pages\ViewReforme;
use App\Filament\Resources\Reformes\RelationManagers\LignesRelationManager;
use App\Models\Reforme;
use App\Models\ReformeMembre;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ReformeResource extends Resource
{
    protected static ?string $model = Reforme::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBoxXMark;

    protected static string|UnitEnum|null $navigationGroup = 'Ressources Matérielles';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'dossier de réforme';

    protected static ?string $pluralModelLabel = 'réformes';

    protected static ?string $navigationLabel = 'Réformes';

    protected static ?string $recordTitleAttribute = 'nom';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if ($user && ! $user->hasRole('admin')) {
            $query->whereDoesntHave('membres', fn ($q) => $q->where('user_id', $user->id));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        $utilisateurs = fn () => User::where('is_active', true)
            ->where('id', '!=', Auth::id())
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'admin'))
            ->orderBy('nom')->get()
            ->mapWithKeys(fn (User $u) => [$u->id => trim($u->prenom . ' ' . $u->nom)])
            ->all();

        return $schema->components([
            Section::make('Décision')
                ->columns(2)
                ->schema([
                    TextInput::make('nom')->label('Intitulé')
                        ->placeholder('Ex. Réforme du matériel informatique 2026')
                        ->required()->maxLength(255)->columnSpanFull(),

                    TextInput::make('decision_numero')->label('N° de la décision')
                        ->placeholder('Ex. 25/2026')
                        ->required()
                        ->maxLength(50)
                        ->unique(table: Reforme::class, column: 'decision_numero', ignoreRecord: true),

                    DatePicker::make('decision_date')
                        ->label('Date de la décision')
                        ->required()
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->maxDate(now()),

                    Textarea::make('notes')->label('Notes')->rows(2)->columnSpanFull(),
                ]),

            Section::make('Commission de réforme')
                ->description('Un président et deux autres membres, employés de l\'application. Le créateur du dossier et les admins ne peuvent pas en faire partie. Seul le président décide de la réforme.')
                ->columns(2)
                ->schema([
                    Select::make('president')->label('Président')
                        ->options($utilisateurs)->searchable()->required(),

                    Select::make('membres')->label('Autres membres (2)')
                        ->options($utilisateurs)->multiple()->minItems(2)->maxItems(2)->searchable()->required(),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('nom')->label('Intitulé'),

            TextEntry::make('statut')->label('Statut')->badge()
                ->formatStateUsing(fn (string $state) => Reforme::STATUTS[$state] ?? $state)
                ->color(fn (string $state) => $state === 'termine' ? 'success' : 'warning'),

            TextEntry::make('decision')->label('Décision')
                ->state(fn (Reforme $r) => $r->decision_numero . ' du ' . $r->decision_date->format('d/m/Y')),

            TextEntry::make('createur.nom')->label('Créé par')->placeholder('—'),

            TextEntry::make('commission')->label('Commission')->listWithLineBreaks()
                ->state(fn (Reforme $r) => $r->membres()->with('user')->get()
                    ->sortBy(fn (ReformeMembre $m) => $m->role === 'president' ? 0 : 1)
                    ->map(fn (ReformeMembre $m) => trim($m->user->prenom . ' ' . $m->user->nom) . ' — ' . ReformeMembre::ROLES[$m->role])
                    ->values()->all()),

            TextEntry::make('termine_le')->label('Terminé le')->dateTime('d/m/Y H:i')->placeholder('—'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('nom')->label('Intitulé')->searchable()->weight('medium'),
                TextColumn::make('decision_numero')->label('Décision')
                    ->description(fn (Reforme $r) => $r->decision_date->format('d/m/Y')),
                TextColumn::make('statut')->label('Statut')->badge()
                    ->formatStateUsing(fn (string $state) => Reforme::STATUTS[$state] ?? $state)
                    ->color(fn (string $state) => $state === 'termine' ? 'success' : 'warning'),
                TextColumn::make('lignes_count')->label('Équipements')->counts('lignes'),
                TextColumn::make('createur.nom')->label('Créé par')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('statut')->options(Reforme::STATUTS),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [LignesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReformes::route('/'),
            'create' => CreateReforme::route('/create'),
            'view' => ViewReforme::route('/{record}'),
        ];
    }
}
