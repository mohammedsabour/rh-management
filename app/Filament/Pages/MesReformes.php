<?php

namespace App\Filament\Pages;

use App\Models\Equipement;
use App\Models\Reforme;
use App\Models\ReformeEquipement;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use RuntimeException;
use UnitEnum;

/**
 * Écran du PRÉSIDENT d'une commission de réforme : il décide, équipement par équipement, de la réforme.
 * Accès par appartenance (président), pas par permission Shield : pas de trait HasPageShield.
 */
class MesReformes extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBoxXMark;

    protected static string|UnitEnum|null $navigationGroup = 'Ressources Matérielles';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Mes réformes';

    protected static ?string $title = 'Mes réformes';

    protected static ?string $slug = 'mes-reformes';

    protected string $view = 'filament.pages.mes-reformes';

    private static function requete()
    {
        return ReformeEquipement::query()
            ->whereHas('reforme.membres', fn ($q) => $q->where('user_id', Auth::id())->where('role', 'president'));
    }

    public static function shouldRegisterNavigation(): bool
    {
        return Auth::check() && self::requete()->exists();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cloturer')
                ->label('Clôturer le dossier')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('danger')
                ->visible(fn () => Reforme::where('statut', 'en_cours')->whereHas('membres', fn ($q) => $q->where('user_id', Auth::id())->where('role', 'president'))->exists())
                ->requiresConfirmation()
                ->modalHeading('Clôturer le dossier de réforme ?')
                ->modalDescription('Tous les équipements du dossier doivent avoir une décision. Après la clôture, plus aucune décision ni aucun ajout n\'est possible et le PV de réforme devient officiel.')
                ->modalSubmitActionLabel('Oui, clôturer')
                ->schema([
                    Select::make('reforme_id')
                        ->label('Dossier à clôturer')
                        ->options(fn () => Reforme::where('statut', 'en_cours')
                            ->whereHas('membres', fn ($q) => $q->where('user_id', Auth::id())->where('role', 'president'))
                            ->orderByDesc('id')->get()
                            ->mapWithKeys(fn (Reforme $r) => [$r->id => $r->nom . ' — décision ' . $r->decision_numero])
                            ->all())
                        ->required(),
                ])
                ->action(function (array $data) {
                    $reforme = Reforme::find($data['reforme_id']);

                    abort_unless($reforme && $reforme->estPresident((int) Auth::id()), 403);

                    try {
                        $reforme->cloturer();
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title('Dossier clôturé')->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(self::requete()->with(['reforme', 'equipement.categorie']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('reforme.nom')->label('Dossier')
                    ->description(fn (ReformeEquipement $l) => 'Décision ' . $l->reforme->decision_numero . ' du ' . $l->reforme->decision_date->format('d/m/Y'))
                    ->wrap(),
                TextColumn::make('equipement.numero_inventaire')->label("N° d'inventaire")->searchable(),
                TextColumn::make('equipement.designation')->label('Désignation')->searchable()->wrap(),
                TextColumn::make('equipement.etat')->label('État')->badge()
                    ->formatStateUsing(fn (?string $state) => Equipement::ETATS[$state] ?? $state),
                TextColumn::make('equipement.statut')->label('Statut')->badge()
                    ->formatStateUsing(fn (?string $state) => Equipement::STATUTS[$state] ?? $state),
                TextColumn::make('expertise')
                    ->label('Expertise')
                    ->state(fn (ReformeEquipement $l) => $l->expertise_document ? 'Voir le document' : '—')
                    ->description(fn (ReformeEquipement $l) => $l->expertise_expert
                        ? $l->expertise_expert . ' — ' . $l->expertise_date?->format('d/m/Y')
                        : null)
                    ->url(fn (ReformeEquipement $l) => $l->expertise_document
                        ? \Illuminate\Support\Facades\Storage::disk('local')->temporaryUrl($l->expertise_document, now()->addMinutes(15))
                        : null)
                    ->openUrlInNewTab()
                    ->color('info'),
                TextColumn::make('decision')->label('Décision')->badge()
                    ->placeholder('À décider')
                    ->formatStateUsing(fn (?string $state) => ReformeEquipement::DECISIONS[$state] ?? $state)
                    ->color(fn (?string $state) => match ($state) {
                        'reforme' => 'success',
                        'refuse' => 'danger',
                        default => 'warning',
                    }),
            ])
            ->recordActions([
                $this->actionDecision('reformer', 'Réformer', 'reforme', 'danger', Heroicon::OutlinedArchiveBoxXMark, false),
                $this->actionDecision('refuser', 'Refuser la réforme', 'refuse', 'gray', Heroicon::OutlinedXCircle, true),

                Action::make('pv')
                    ->label('PV')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->visible(fn (ReformeEquipement $l) => $l->reforme->est_termine)
                    ->url(fn (ReformeEquipement $l) => route('reformes.pv', $l->reforme))
                    ->openUrlInNewTab(),
            ]);
    }

    private function actionDecision(string $nom, string $label, string $decision, string $couleur, $icone, bool $remarqueObligatoire): Action
    {
        return Action::make($nom)
            ->label($label)
            ->icon($icone)
            ->color($couleur)
            ->visible(fn (ReformeEquipement $l) => $l->decision === null && ! $l->reforme->est_termine)
            ->modalHeading(fn (ReformeEquipement $l) => $label . ' : « ' . $l->equipement->designation . ' »')
            ->modalDescription($decision === 'reforme'
                ? 'L\'équipement passera au statut « Réformé ». Cette décision est définitive.'
                : 'L\'équipement reste dans le patrimoine. Cette décision est définitive.')
            ->modalSubmitActionLabel('Confirmer')
            ->schema([
                Textarea::make('remarque')->label('Remarque de la commission')->rows(2)->required($remarqueObligatoire),
            ])
            ->action(function (ReformeEquipement $l, array $data) use ($decision) {
                try {
                    $l->decider($decision, $data['remarque'] ?? null, (int) Auth::id());
                } catch (RuntimeException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()->title('Décision enregistrée')->success()->send();
            });
    }
}