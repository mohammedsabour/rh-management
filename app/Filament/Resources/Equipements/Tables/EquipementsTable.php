<?php

namespace App\Filament\Resources\Equipements\Tables;

use App\Models\Affectation;
use App\Models\Departement;
use App\Models\Emplacement;
use App\Models\Equipement;
use App\Models\Reforme;
use App\Models\User;
use App\Models\Location;
use App\Filament\Resources\Locations\LocationResource;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Validation\Rule;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;


class EquipementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'categorie',
                'emplacement',
                'affectationEnCours.employe',
                'affectationEnCours.departement',
            ]))
            ->columns([
                ImageColumn::make('photo')
                    ->label('')
                    ->disk('local')
                    ->visibility('private')
                    ->circular()
                    ->size(36),
                TextColumn::make('code_barre')
                    ->label('Code-barres')
                    ->searchable()
                    ->copyable()
                    ->fontFamily('mono')
                    ->sortable(),

                TextColumn::make('designation')
                    ->label('Désignation')
                    ->description(fn (Equipement $record) => collect([$record->marque, $record->modele])->filter()->implode(' '))
                    ->searchable(['designation', 'marque', 'modele', 'numero_serie', 'numero_inventaire'])
                    ->sortable()
                    ->wrap(),

                TextColumn::make('nature')->label('Nature')->badge()
                    ->formatStateUsing(fn (string $state) => Equipement::NATURES[$state] ?? $state)
                    ->color(fn (string $state) => $state === 'location' ? 'warning' : 'gray')
                    ->toggleable(),

                TextColumn::make('categorie.nom')
                    ->label('Catégorie')
                    ->sortable(),

                TextColumn::make('etat')
                    ->label('État')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Equipement::ETATS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'neuf' => 'success',
                        'bon' => 'info',
                        'use' => 'warning',
                        'degrade' => 'danger',
                        default => 'gray',
                    }),
                
                TextColumn::make('statut')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Equipement::STATUTS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'en_stock' => 'info',
                        'affecte' => 'success',
                        'loue' => 'warning',
                        'en_maintenance' => 'warning',
                        'perdu' => 'danger',
                        default => 'gray',
                    }),
                
                TextColumn::make('detenteur')
                    ->label('Détenteur')
                    ->state(function (Equipement $record) {
                        $affectation = $record->affectationEnCours;

                        if (! $affectation) {
                            return null;
                        }

                        if ($record->statut === 'loue') {
                            $l = $record->ligneLocationEnCours?->location?->locataire;
                            return $l ? $l->nom_complet . ' — ' . $l->organisme : null;
                        }
 
                        return $affectation->employe
                            ? trim($affectation->employe->prenom . ' ' . $affectation->employe->nom)
                            : $affectation->departement?->nom;
                    })
                    ->placeholder('—'),
 
                TextColumn::make('emplacement.nom')
                    ->label('Emplacement')
                    ->placeholder('—')
                    ->toggleable(),
 
                TextColumn::make('numero_serie')
                    ->label('N° de série')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('categorie_id')
                    ->label('Catégorie')
                    ->relationship('categorie', 'nom'),
                    
                SelectFilter::make('nature')
                    ->label('Nature')
                    ->options(Equipement::NATURES),
 
                SelectFilter::make('statut')
                    ->label('Statut')
                    ->options(Equipement::STATUTS),
 
                SelectFilter::make('etat')
                    ->label('État')
                    ->options(Equipement::ETATS),
 
                SelectFilter::make('emplacement_id')
                    ->label('Emplacement')
                    ->relationship('emplacement', 'nom'),
            ])
            ->recordActions([
                ActionGroup::make([
                    self::actionAffecter(),
                    self::actionRestituer(),
                    self::actionLouer(),
                    self::actionReformer(),
                    Action::make('etiquette')
                        ->label('Étiquette')
                        ->icon(Heroicon::OutlinedQrCode)
                        ->url(fn ($record) => route('inventaire.etiquettes', ['ids' => $record->id]))
                        ->openUrlInNewTab(),
                    ViewAction::make(),
                    EditAction::make(),
                ])
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('etiquettes')
                        ->label('Imprimer les étiquettes')
                        ->icon(Heroicon::OutlinedPrinter)
                        ->action(fn (Collection $records) => redirect()->route('inventaire.etiquettes', [
                            'ids' => $records->pluck('id')->implode(','),
                        ]))
                        ->openUrlInNewTab()
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                    self::bulkLouer(),

                    BulkAction::make('definir_nature')
                        ->label('Définir la nature')
                        ->icon(Heroicon::OutlinedTag)
                        ->visible(fn () => config('inventaire.nature_modifiable') && auth()->user()?->hasRole('admin'))
                        ->schema([Select::make('nature')->label('Nature')->options(Equipement::NATURES)->required()])
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records, array $data) {
                            $modifies = 0;
                            foreach ($records->where('statut', 'en_stock') as $e) {
                                $e->update(['nature' => $data['nature']]);
                                $modifies++;
                            }
                            Notification::make()->success()
                                ->title("{$modifies} équipement(s) mis à jour")
                                ->body($records->count() > $modifies ? ($records->count() - $modifies) . ' ignoré(s) : non disponibles.' : null)
                                ->send();
                        }),
                ]),
            ]);
    }

    private static function actionAffecter(): Action
    {
        return Action::make('affecter')
            ->label('Affecter')
            ->icon(Heroicon::OutlinedUserPlus)
            ->color('success')
            ->visible(fn (Equipement $record) => $record->nature === 'publique'
                && in_array($record->statut, ['en_stock', 'affecte'], true)
                && Gate::allows('affecter', $record))
            ->modalHeading(fn (Equipement $record) => 'Affecter « ' . $record->designation . ' »')
            ->modalSubmitActionLabel('Affecter')
            ->schema([
                Select::make('employe_id')
                    ->label('Employé')
                    ->options(fn () => User::where('is_active', true)->orderBy('nom')->get()
                        ->mapWithKeys(fn (User $u) => [$u->id => trim($u->prenom . ' ' . $u->nom)]))
                    ->searchable()
                    ->live()
                    ->disabled(fn (Get $get) => filled($get('departement_id')))
                    ->requiredWithout('departement_id'),

                Select::make('departement_id')
                    ->label('Ou département (bien partagé)')
                    ->options(fn () => Departement::orderBy('nom')->pluck('nom', 'id'))
                    ->searchable()
                    ->live()
                    ->disabled(fn (Get $get) => filled($get('employe_id')))
                    ->requiredWithout('employe_id'),

                DatePicker::make('date_debut')
                    ->label("Date d'affectation")
                    ->default(now())
                    ->minDate(fn (Equipement $record) => $record->affectationEnCours?->date_debut)
                    ->maxDate(today())
                    ->required(),

                Select::make('emplacement_id')
                    ->label('Rangé dans (emplacement)')
                    ->options(fn () => Emplacement::with('parent.parent.parent')->get()
                        ->mapWithKeys(fn (Emplacement $e) => [$e->id => $e->chemin_complet])
                        ->sort())
                    ->default(fn (Equipement $record) => $record->emplacement_id)
                    ->searchable()
                    ->required()
                    ->createOptionForm([
                        TextInput::make('nom')->label('Nom')->placeholder('Ex. Bureau 12')->required()->maxLength(255),
                        TextInput::make('code')->label('Code')->helperText('Facultatif (ex. A-1-12)')
                            ->maxLength(20)
                            ->rule(Rule::unique('emplacements', 'code')),
                        Select::make('type')->label('Type')->options(Emplacement::TYPES)->default('bureau')->required()->native(false),
                        Select::make('departement_id')->label('Département')->placeholder('Aucun')
                            ->options(fn () => Departement::orderBy('nom')->pluck('nom', 'id'))
                            ->searchable()
                            ->columnSpanFull(),
                    ])
                    ->createOptionUsing(fn (array $data) => Emplacement::create($data)->getKey()),
 
                Textarea::make('notes')
                    ->label('Notes')
                    ->rows(2),
            ])
            ->action(function (Equipement $record, array $data) {
                try {
                    DB::transaction(function () use ($record, $data) {
                        $equipement = Equipement::whereKey($record->id)->lockForUpdate()->firstOrFail();

                        if (! in_array($equipement->statut, ['en_stock', 'affecte'], true)) {
                            throw new \RuntimeException('Cet équipement ne peut plus être affecté (statut : '
                                . (Equipement::STATUTS[$equipement->statut] ?? $equipement->statut) . ').');
                        }

                        Affectation::where('equipement_id', $equipement->id)
                            ->whereNull('date_fin')
                            ->update(['date_fin' => $data['date_debut']]);

                        Affectation::create([
                            'equipement_id' => $equipement->id,
                            'employe_id' => $data['employe_id'] ?? null,
                            'departement_id' => $data['departement_id'] ?? null,
                            'date_debut' => $data['date_debut'],
                            'notes' => $data['notes'] ?? null,
                            'cree_par' => Auth::id(),
                        ]);

                        $equipement->update([
                            'statut' => 'affecte',
                            'emplacement_id' => $data['emplacement_id'] ?? $equipement->emplacement_id,
                        ]);
                    });
                } catch (\RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Équipement affecté')->send();
            });
    }
 
    private static function actionRestituer(): Action
    {
        return Action::make('restituer')
            ->label('Restituer')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->visible(fn (Equipement $record) => $record->statut === 'affecte' && Gate::allows('affecter', $record))
            ->modalHeading(fn (Equipement $record) => 'Restituer « ' . $record->designation . ' »')
            ->modalSubmitActionLabel('Restituer')
            ->schema([
                DatePicker::make('date_fin')
                    ->label('Date de restitution')
                    ->default(now())
                    ->required(),
 
                Select::make('emplacement_id')
                    ->label('Rangé dans (emplacement)')
                    ->options(fn () => Emplacement::with('parent.parent.parent')->get()
                        ->mapWithKeys(fn (Emplacement $e) => [$e->id => $e->chemin_complet]))
                    ->searchable(),
            ])
            ->action(function (Equipement $record, array $data) {
                DB::transaction(function () use ($record, $data) {
                    Affectation::where('equipement_id', $record->id)
                        ->whereNull('date_fin')
                        ->update(['date_fin' => $data['date_fin']]);
 
                    $record->update([
                        'statut' => 'en_stock',
                        'emplacement_id' => $data['emplacement_id'] ?? $record->emplacement_id,
                    ]);
                });
 
                Notification::make()->success()->title('Équipement restitué')->send();
            });
    }

    public static function actionLouer(): Action
    {
        return Action::make('louer')
            ->label('À louer')
            ->icon(Heroicon::OutlinedTruck)
            ->color('warning')
            ->visible(fn (Equipement $record) => $record->nature === 'location'
                && $record->statut === 'en_stock'
                && Gate::allows('louer', $record))
            ->url(fn (Equipement $record) => LocationResource::getUrl('create', ['equipements' => (string) $record->id]));
    }

    public static function actionsStatut(): array
    {
        return [
            self::actionReformer(),
            self::transition('perdu', 'Déclarer perdu', Heroicon::OutlinedQuestionMarkCircle, 'danger', ['en_stock', 'affecte', 'en_maintenance'], 'perdu'),
        ];
    }

    public static function actionReformer(): Action
    {
        return Action::make('reformer')
            ->label('Réformer')
            ->icon(Heroicon::OutlinedArchiveBoxXMark)
            ->color('danger')
            ->visible(fn (Equipement $record) => Reforme::equipementsEligibles()->whereKey($record->id)->exists())
            ->modalHeading(fn (Equipement $record) => 'Réformer « ' . $record->designation . ' »')
            ->modalDescription("L'équipement est ajouté à un dossier de réforme en cours, avec le document de justification d'un expert. Son statut ne change pas maintenant : le président de la commission du dossier décidera de la réforme.")
            ->modalSubmitActionLabel('Soumettre à la commission')
            ->schema([
                TextInput::make('expertise_expert')
                    ->label("Nom de l'expert ou du bureau d'expertise")
                    ->required()->maxLength(255),

                DatePicker::make('expertise_date')
                    ->label("Date de l'expertise")
                    ->required()->native(false)->displayFormat('d/m/Y')->maxDate(now()),

                FileUpload::make('expertise_document')
                    ->label("Document d'expertise (PDF)")
                    ->disk('local')
                    ->directory('reformes/expertises')
                    ->visibility('private')
                    ->acceptedFileTypes(['application/pdf'])
                    ->maxSize(8192)
                    ->required(),

                Select::make('reforme_id')
                    ->label('Dossier de réforme (décision et commission)')
                    ->options(fn () => Reforme::where('statut', 'en_cours')->orderByDesc('id')->get()
                        ->mapWithKeys(fn (Reforme $r) => [$r->id => $r->nom . ' — décision ' . $r->decision_numero])
                        ->all())
                    ->helperText("Aucun dossier ? Créez-le d'abord dans Inventaire > Réformes (décision + commission).")
                    ->required(),
            ])
            ->action(function (Equipement $record, array $data) {
                $reforme = Reforme::where('statut', 'en_cours')->find($data['reforme_id']);

                if (! $reforme || ! Reforme::equipementsEligibles()->whereKey($record->id)->exists()) {
                    Notification::make()->danger()->title('Cet équipement ne peut pas être soumis à ce dossier.')->send();

                    return;
                }

                $reforme->lignes()->create([
                    'equipement_id' => $record->id,
                    'expertise_document' => $data['expertise_document'],
                    'expertise_expert' => $data['expertise_expert'],
                    'expertise_date' => $data['expertise_date'],
                ]);

                Notification::make()->success()
                    ->title('Équipement soumis à la commission')
                    ->body('Le statut ne change pas : le président de la commission décidera de la réforme.')
                    ->send();
            });
    }

    private static function transition(string $nom, string $label, $icone, string $couleur, array $depuis, string $vers): Action
    {
        return Action::make($nom)
            ->label($label)
            ->icon($icone)
            ->color($couleur)
            ->visible(fn (Equipement $record) => in_array($record->statut, $depuis, true))
            ->requiresConfirmation()
            ->modalHeading(fn (Equipement $record) => $label . ' : « ' . $record->designation . ' »')
            ->action(function (Equipement $record) use ($vers) {
                DB::transaction(function () use ($record, $vers) {
                    // Un bien qui quitte l'état « affecté » ferme son affectation en cours
                    if ($record->statut === 'affecte') {
                        Affectation::where('equipement_id', $record->id)
                            ->whereNull('date_fin')
                            ->update(['date_fin' => now()->toDateString()]);
                    }

                    $record->update(['statut' => $vers]);
                });

                Notification::make()->success()->title('Statut mis à jour : ' . Equipement::STATUTS[$vers])->send();
            });
    }

    public static function bulkLouer(): BulkAction
    {
        return BulkAction::make('louer_selection')
            ->label('Créer une location')
            ->icon(Heroicon::OutlinedTruck)
            ->visible(fn () => Gate::allows('louer', Equipement::class))
            ->action(function (Collection $records, $livewire) {
                $louables = $records->filter(fn (Equipement $e) => $e->nature === 'location' && $e->statut === 'en_stock');

                if ($louables->isEmpty()) {
                    Notification::make()->warning()
                        ->title('Aucun équipement louable dans la sélection')
                        ->body('Seuls les équipements de nature « location » en stock peuvent être loués.')
                        ->send();

                    return;
                }

                if ($louables->count() < $records->count()) {
                    Notification::make()->warning()
                        ->title(($records->count() - $louables->count()) . ' équipement(s) ignoré(s) (non louables ou indisponibles)')
                        ->send();
                }

                $livewire->redirect(LocationResource::getUrl('create', ['equipements' => $louables->pluck('id')->implode(',')]));
            });
    }
}