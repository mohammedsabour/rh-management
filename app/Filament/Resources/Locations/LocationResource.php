<?php

namespace App\Filament\Resources\Locations;

use App\Filament\Resources\Locataires\LocataireResource;
use App\Filament\Resources\Locations\Pages\CreateLocation;
use App\Filament\Resources\Locations\Pages\EditLocation;
use App\Filament\Resources\Locations\Pages\ListLocations;
use App\Filament\Resources\Locations\Pages\ViewLocation;
use App\Filament\Resources\Locations\RelationManagers\PaiementsRelationManager;
use App\Models\Equipement;
use App\Models\Locataire;
use App\Models\Location;
use App\Models\LocationLigne;
use App\Models\PaiementLocation;
use App\Support\CodeBarre;
use App\Support\Format;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Actions;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use UnitEnum;
use Filament\Actions\ActionGroup;

class LocationResource extends Resource
{
    protected static ?string $model = Location::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::DocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = 'Location';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'location';

    protected static ?string $pluralModelLabel = 'locations';

    protected static ?string $recordTitleAttribute = 'numero';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
                    Select::make('locataire_id')->label('Locataire')
                        ->relationship('locataire', 'nom')
                        ->getOptionLabelFromRecordUsing(fn (Locataire $r) => $r->libelle)
                        ->searchable(['nom', 'prenom', 'organisme'])
                        ->preload()
                        ->required()
                        ->createOptionForm(LocataireResource::champs())
                        ->createOptionModalHeading('Nouveau locataire'),
                    TextInput::make('objet')->label('Objet de la location')
                        ->placeholder('Ex. Fête de l\'artisanat')->maxLength(255),

                    DatePicker::make('date_debut')->label('Date de sortie')
                        ->default(now())->required()->native(false)->displayFormat('d/m/Y')->live(),

                    DatePicker::make('date_fin_prevue')->label('Date de retour prévue')
                        ->required()->native(false)->displayFormat('d/m/Y')
                        ->afterOrEqual('date_debut')
                        ->minDate(fn ($get) => $get('date_debut')),

                    Textarea::make('observations')->label('Observations')->rows(2)->columnSpanFull(),

                    Repeater::make('lignes')
                        ->relationship()
                        ->label('Equipments a loué')
                        ->addActionLabel('Ajouter un équipement')
                        ->minItems(1)
                        ->columnspanfull()
                        ->default(fn () => self::lignesInitiales())
                        ->columns(4)
                        ->schema([
                            Select::make('equipement_id')->label('Équipement')
                                ->searchable()
                                ->required()
                                ->distinct()
                                ->options(fn () => self::equipementsLouables()->orderBy('designation')->limit(50)->get()
                                    ->mapWithKeys(fn (Equipement $e) => [$e->id => self::libelleEquipement($e)])->all())
                                ->getSearchResultsUsing(fn (string $search) => self::equipementsLouables()
                                    ->where(fn ($q) => $q
                                        ->where('code_barre', 'ilike', "%{$search}%")
                                        ->orWhere('numero_inventaire', 'ilike', "%{$search}%")
                                        ->orWhere('designation', 'ilike', "%{$search}%"))
                                    ->orderBy('designation')->limit(50)->get()
                                    ->mapWithKeys(fn (Equipement $e) => [$e->id => self::libelleEquipement($e)])->all())
                                ->getOptionLabelUsing(fn ($value) => ($e = Equipement::find($value)) ? self::libelleEquipement($e) : null)
                                ->columnSpan(2),

                            Select::make('mode_tarif')->label('Tarif')
                                ->options(LocationLigne::MODES)->default('jour')->required()->native(false),

                            TextInput::make('tarif')->label('Montant (DA)')
                                ->helperText('Forfait : total pour la durée. Par jour : prix journalier.')
                                ->numeric()->minValue(0)->step(0.01)->required(),
                        ]),

                ]);
    }

    public static function equipementsLouables(): Builder
    {
        return Equipement::query()->louables();
    }

    public static function libelleEquipement(Equipement $e): string
    {
        return $e->code_barre . ' — ' . $e->designation . ' (' . $e->numero_inventaire . ')';
    }

    public static function lignesInitiales(): array
    {
        $ids = collect(explode(',', (string) request()->query('equipements')))
            ->map(fn ($i) => (int) $i)->filter()->unique()->values();

        $equipements = $ids->isEmpty()
            ? collect()
            : self::equipementsLouables()->whereIn('id', $ids)->orderBy('designation')->get();

        if ($equipements->isEmpty()) {
            return [[]];
        }

        return $equipements->map(fn (Equipement $e) => [
            'equipement_id' => $e->id,
            'mode_tarif' => 'jour',
            'tarif' => null,
        ])->all();
    }

    /* ===================== Fiche ===================== */

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components ([
            TextEntry::make('numero')->label('N°')->placeholder('Non attribué (brouillon)'),
            TextEntry::make('statut')->label('Statut')->badge()
                ->formatStateUsing(fn ($state) => Location::STATUTS[$state] ?? $state)
                ->color(fn ($state) => self::couleurStatut($state)),
            TextEntry::make('est_en_retard')->label('Échéance')
                ->formatStateUsing(fn ($state) => $state ? 'En retard' : '—')
                ->badge()->color(fn ($state) => $state ? 'danger' : 'gray'),
            TextEntry::make('objet')->label('Objet')->placeholder('—'),
            TextEntry::make('locataire_nom')->label('Locataire')
                ->state(fn (Location $r) => self::identite($r, fn ($d) => trim($d['prenom'] . ' ' . $d['nom'] . ' /' .$d['organisme'])))
                ->columnSpan(2),
                    
            TextEntry::make('date_debut')->label('Sortie le')->date('d/m/Y'),
            TextEntry::make('date_fin_prevue')->label('Retour prévu le')->date('d/m/Y'),
            TextEntry::make('jours_prevus')->label('Durée prévue')->suffix(' jour(s)'),
                    
            TextEntry::make('date_retour')->label('Retourné le')->date('d/m/Y')->placeholder('—'),
            TextEntry::make('jours_reels')->label('Durée réelle')->suffix(' jour(s)')->placeholder('—'),
            TextEntry::make('nb_equipements')->label('Nombre d\'équipements')
                    ->state(fn (Location $r) => $r->lignes()->count())
                    ->formatStateUsing(fn ($state) => $state . ' équipement' . ($state > 1 ? 's' : ''))
                    ->badge()->color('info')->size('lg'),

            TextEntry::make('observations')->label('Observations')->placeholder('—')->columnSpanFull(),

            Actions::make([self::actionVoirEquipements()]),
            Actions::make([self::actionVoirMontants()]),
            
        ]);
    }

    private static function identite(Location $r, callable $format): string
    {
        $d = $r->locataire_snapshot ?: $r->locataire?->only(['nom', 'prenom', 'poste', 'organisme', 'telephone']);

        return $d ? (string) $format($d) : '—';
    }

    /* ===================== Liste ===================== */

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['locataire', 'lignes'])
                ->withCount('lignes')
                ->withSum(['paiements as paye_valide' => fn ($q) => $q->whereNull('annule_le')], 'montant'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('numero')->label('N°')->placeholder('Brouillon')->sortable()->searchable(),
                TextColumn::make('locataire')->label('Locataire')
                    ->state(fn (Location $r) => $r->locataire?->nom_complet)
                    ->description(fn (Location $r) => $r->locataire?->organisme)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('locataire', fn ($q) => $q
                        ->where('nom', 'ilike', "%{$search}%")
                        ->orWhere('prenom', 'ilike', "%{$search}%")
                        ->orWhere('organisme', 'ilike', "%{$search}%"))),
                TextColumn::make('objet')->label('Objet')->limit(30)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('date_debut')->label('Sortie')->date('d/m/Y')->sortable(),
                TextColumn::make('date_fin_prevue')->label('Retour prévu')->date('d/m/Y')->sortable(),
                TextColumn::make('lignes_count')->label('Équipements')->sortable(),
                TextColumn::make('total')->label('Total')
                    ->state(fn (Location $r) => $r->total_du)
                    ->formatStateUsing(fn ($state) => Format::da($state)),
                TextColumn::make('reste')->label('Reste à payer')
                    ->state(fn (Location $r) => $r->statut === 'annulee' || $r->statut === 'brouillon' ? null : $r->reste_a_payer)
                    ->formatStateUsing(fn ($state) => $state === null ? '—' : Format::da($state))
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success'),
                TextColumn::make('statut')->label('Statut')->badge()
                    ->formatStateUsing(fn ($state) => Location::STATUTS[$state] ?? $state)
                    ->color(fn ($state) => self::couleurStatut($state))
                    ->description(fn (Location $r) => $r->est_en_retard ? 'En retard' : null),
                TextColumn::make('barcode_value')->label('Code-barres')->searchable()->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('statut')->label('Statut')->options(Location::STATUTS),
                Filter::make('en_retard')->label('En retard')
                    ->query(fn (Builder $query) => $query->where('statut', 'en_cours')->whereDate('date_fin_prevue', '<', today())),
                SelectFilter::make('locataire_id')->label('Locataire')
                    ->relationship('locataire', 'nom')
                    ->getOptionLabelFromRecordUsing(fn (Locataire $r) => $r->libelle)
                    ->searchable()->preload(),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    self::actionPdf(),
                    self::actionRemettre(),
                    self::actionRetour(),
                    self::actionEncaisser(),
                    self::actionAnnuler(),
                    DeleteAction::make(),
                ]),
            ]);
    }

    public static function couleurStatut(?string $statut): string
    {
        return match ($statut) {
            'en_cours' => 'info',
            'terminee' => 'success',
            'annulee' => 'danger',
            default => 'warning',
        };
    }

    /* ===================== Actions ===================== */

    public static function actionVoirEquipements(): Action
    {
        return Action::make('voir_equipements')
            ->label('Liste des équipements')
            ->icon(Heroicon::OutlinedListBullet)
            ->color('gray')
            ->button()
            ->modalHeading(fn (Location $record) => 'Équipements — ' . ($record->numero ?: 'brouillon'))
            ->modalWidth(Width::SevenExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Fermer')
            ->modalContent(fn (Location $record) => view('locations.equipements-modal', [
                'location' => $record,
                'lignes' => $record->lignes()->with('equipement')->orderBy('id')->get(),
            ]));
    }

    public static function actionVoirMontants(): Action
    {
        return Action::make('voir_montants')
            ->label('Détail des montants')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('gray')
            ->button()
            ->modalHeading(fn (Location $record) => 'Montants — ' . ($record->numero ?: 'brouillon'))
            ->modalWidth(Width::FiveExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Fermer')
            ->modalContent(fn (Location $record) => view('locations.montants-modal', [
                'location' => $record,
                'lignes' => $record->lignes()->with('equipement')->orderBy('id')->get(),
                'paiements' => $record->paiements()->reorder('id')->get(),
            ]));
    }

    public static function actionScanner(): Action
    {
        return Action::make('scanner')
            ->label('Scanner')
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->modalHeading('Scanner une décharge')
            ->modalDescription('Cliquez dans le champ puis scannez le code-barres du document.')
            ->modalSubmitActionLabel('Ouvrir')
            ->schema([
                TextInput::make('code')->label('Code-barres')->autofocus()->required()
                    ->placeholder('550e8400-e29b-41d4-a716-446655440000'),
            ])
            ->action(function (array $data) {
                $location = Location::where('barcode_value', CodeBarre::nettoyer($data['code']))->first();

                if (! $location || ! Gate::allows('view', $location)) {
                    Notification::make()->danger()->title('Aucune location ne correspond à ce code-barres.')->send();

                    return;
                }

                return redirect(self::getUrl('view', ['record' => $location]));
            });
    }

    /** Décharge PDF (route créée avec l'étape PDF : tant qu'elle n'existe pas, le bouton reste masqué). */
    public static function actionPdf(): Action
    {
        return Action::make('pdf')
            ->label(fn (Location $record) => $record->statut === 'brouillon' ? 'Aperçu de la décharge' : 'Imprimer la décharge')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('info')
            ->visible(fn (Location $record) => $record->statut !== 'annulee' && Route::has('locations.decharge.pdf'))
            ->url(fn (Location $record) => route('locations.decharge.pdf', $record))
            ->openUrlInNewTab();
    }

    public static function actionRemettre(): Action
    {
        return Action::make('remettre')
            ->label('Remettre le matériel')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Location $record) => $record->statut === 'brouillon' && Gate::allows('remettre', $record))
            ->requiresConfirmation()
            ->modalHeading('Remettre le matériel au locataire ?')
            ->modalDescription('Les équipements passent au statut « Loué », la décharge est numérotée et les tarifs sont figés. La location ne sera plus modifiable.')
            ->modalSubmitActionLabel('Oui, remettre')
            ->action(function (Location $record) {
                try {
                    $record->remettre((int) Auth::id());
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title("Location {$record->numero} remise")->send();
            });
    }

    /** Retour TOTAL : date + état constaté de chaque équipement (+ observation, indemnité éventuelle). */
    public static function actionRetour(): Action
    {
        return Action::make('retour')
            ->label('Enregistrer le retour')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('success')
            ->visible(fn (Location $record) => $record->statut === 'en_cours' && Gate::allows('retourner', $record))
            ->modalHeading('Retour du matériel')
            ->modalDescription("Le retour est total : renseignez l'état constaté de chaque équipement. Par jour : le montant est calculé jusqu'à la date de retour.")
            ->modalWidth(Width::FourExtraLarge)
            ->modalSubmitActionLabel('Enregistrer le retour')
            ->fillForm(fn (Location $record): array => [
                'date_retour' => today()->toDateString(),
                'lignes' => $record->lignes()->with('equipement')->get()->map(fn (LocationLigne $l) => [
                    'ligne_id' => $l->id,
                    'equipement' => self::libelleEquipement($l->equipement),
                    'etat' => $l->etat_sortie ?? 'bon',
                    'indemnite' => 0,
                    'observation' => null,
                ])->all(),
            ])
            ->schema([
                DatePicker::make('date_retour')->label('Date de retour')
                    ->required()->native(false)->displayFormat('d/m/Y')->maxDate(now()),

                Repeater::make('lignes')->label('Équipements retournés')
                    ->addable(false)->deletable(false)->reorderable(false)
                    ->columns(4)
                    ->schema([
                        Hidden::make('ligne_id'),
                        TextInput::make('equipement')->label('Équipement')->disabled()->dehydrated(false)->columnSpanFull(),
                        Select::make('etat')->label('État constaté')
                            ->options(Equipement::ETATS)->required()->native(false),
                        TextInput::make('indemnite')->label('Indemnité (DA)')
                            ->helperText('Perte ou détérioration')->numeric()->minValue(0)->step(0.01)->default(0),
                        TextInput::make('observation')->label('Observation')->columnSpan(2),
                    ]),
            ])
            ->action(function (Location $record, array $data) {
                $retours = [];
                foreach ($data['lignes'] as $item) {
                    $retours[(int) $item['ligne_id']] = [
                        'etat' => $item['etat'],
                        'observation' => $item['observation'] ?? null,
                        'indemnite' => $item['indemnite'] ?? 0,
                    ];
                }

                try {
                    $record->enregistrerRetour($retours, $data['date_retour'], (int) Auth::id());
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title("Retour de {$record->numero} enregistré")->send();
            });
    }

    public static function actionEncaisser(): Action
    {
        return Action::make('encaisser')
            ->label('Encaisser')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('warning')
            ->visible(fn (Location $record) => in_array($record->statut, ['en_cours', 'terminee'], true)
                && $record->reste_a_payer > 0
                && Gate::allows('encaisser', $record))
            ->modalHeading(fn (Location $record) => 'Paiement — ' . $record->numero)
            ->modalDescription(fn (Location $record) => 'Reste à payer : ' . Format::da($record->reste_a_payer))
            ->modalSubmitActionLabel('Enregistrer le paiement')
            ->schema(fn (Location $record) => [
                TextInput::make('montant')->label('Montant (DA)')
                    ->numeric()->minValue(0.01)->maxValue($record->reste_a_payer)->step(0.01)->required()
                    ->default($record->reste_a_payer),
                DatePicker::make('date_paiement')->label('Date')
                    ->default(now())->required()->native(false)->displayFormat('d/m/Y')->maxDate(now()),
                Select::make('mode')->label('Mode de paiement')
                    ->options(PaiementLocation::MODES)->default('especes')->required()->native(false),
                TextInput::make('reference')->label('Référence')->placeholder('N° de chèque ou de virement')->maxLength(100),
                Textarea::make('observations')->label('Observations')->rows(2),
            ])
            ->action(function (Location $record, array $data) {
                try {
                    $paiement = $record->enregistrerPaiement(
                        (float) $data['montant'], $data['date_paiement'], $data['mode'],
                        $data['reference'] ?? null, (int) Auth::id(), $data['observations'] ?? null,
                    );
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title("Paiement enregistré ({$paiement->numero})")->send();
            });
    }

    public static function actionAnnuler(): Action
    {
        return Action::make('annuler')
            ->label('Annuler')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Location $record) => $record->statut === 'brouillon' && Gate::allows('annuler', $record))
            ->modalHeading('Annuler ce brouillon ?')
            ->modalSubmitActionLabel('Oui, annuler')
            ->schema([
                Textarea::make('motif')->label("Motif de l'annulation")->rows(2)->required(),
            ])
            ->action(function (Location $record, array $data) {
                try {
                    $record->annuler((int) Auth::id(), $data['motif']);
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Location annulée')->send();
            });
    }

    public static function getRelations(): array
    {
        return [PaiementsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLocations::route('/'),
            'create' => CreateLocation::route('/create'),
            'view' => ViewLocation::route('/{record}'),
            'edit' => EditLocation::route('/{record}/edit'),
        ];
    }
}
