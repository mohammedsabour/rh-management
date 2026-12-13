<?php

namespace App\Filament\Resources\MouvementsStock\Pages;

use App\Filament\Resources\MouvementsStock\MouvementStockResource;
use App\Models\CategorieProduit;
use App\Models\MouvementStock;
use App\Models\Produit;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/**
 * Journal des mouvements : deux exports, chacun avec son formulaire (période / filtres).
 * Bouton principal de la fenêtre : PDF (ouvert dans un nouvel onglet). Second bouton : Excel (téléchargement direct).
 */
class ListMouvementsStock extends ListRecords
{
    protected static string $resource = MouvementStockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->actionExporterJournal(),
            $this->actionEtatStock(),
        ];
    }

    /* ---------------------------------- Journal des mouvements ---------------------------------- */

    private function actionExporterJournal(): Action
    {
        return Action::make('exporter')
            ->label('Exporter')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('info')
            ->visible(fn () => Gate::allows('viewAny', MouvementStock::class))
            ->modalHeading('Exporter le journal des mouvements')
            ->modalDescription('Choisissez la période et les filtres, puis le format.')
            ->modalSubmitActionLabel('Ouvrir en PDF')
            ->extraModalFooterActions(fn (Action $action) => [
                $action->makeModalSubmitAction('xlsx', arguments: ['format' => 'xlsx'])
                    ->label('Télécharger en Excel')
                    ->color('success'),
            ])
            ->schema([
                Select::make('periode')->label('Période')
                    ->options([
                        'mois_courant' => 'Mois en cours',
                        'mois_precedent' => 'Mois précédent',
                        'mois' => 'Un mois précis',
                        'annee' => 'Une année',
                        'personnalisee' => 'Du … au …',
                    ])
                    ->default('mois_courant')->native(false)->live()->required(),

                Select::make('mois')->label('Mois')
                    ->options(self::mois())->default(now()->month)->native(false)
                    ->required(fn (Get $get) => $get('periode') === 'mois')
                    ->visible(fn (Get $get) => $get('periode') === 'mois'),

                Select::make('annee')->label('Année')
                    ->options(self::annees())->default(now()->year)->native(false)
                    ->required(fn (Get $get) => in_array($get('periode'), ['mois', 'annee'], true))
                    ->visible(fn (Get $get) => in_array($get('periode'), ['mois', 'annee'], true)),

                DatePicker::make('du')->label('Du')->native(false)->displayFormat('d/m/Y')
                    ->required(fn (Get $get) => $get('periode') === 'personnalisee')
                    ->visible(fn (Get $get) => $get('periode') === 'personnalisee'),

                DatePicker::make('au')->label('Au')->native(false)->displayFormat('d/m/Y')
                    ->afterOrEqual('du')
                    ->required(fn (Get $get) => $get('periode') === 'personnalisee')
                    ->visible(fn (Get $get) => $get('periode') === 'personnalisee'),

                Select::make('categorie')->label('Catégorie')
                    ->options(fn () => CategorieProduit::orderBy('nom')->pluck('nom', 'id')->all())
                    ->placeholder('Toutes')->native(false),

                Select::make('produit')->label('Produit')
                    ->options(fn () => Produit::orderBy('designation')->pluck('designation', 'id')->all())
                    ->placeholder('Tous')->searchable()->native(false),

                Select::make('type')->label('Type de mouvement')
                    ->options(MouvementStock::TYPES)->placeholder('Tous')->native(false),
            ])
            ->action(function (array $data, array $arguments, $livewire) {
                $url = route('stock.rapport.journal', array_filter([
                    'format' => $arguments['format'] ?? 'pdf',
                    'periode' => $data['periode'] ?? 'mois_courant',
                    'mois' => $data['mois'] ?? null,
                    'annee' => $data['annee'] ?? null,
                    'du' => $data['du'] ?? null,
                    'au' => $data['au'] ?? null,
                    'categorie' => $data['categorie'] ?? null,
                    'produit' => $data['produit'] ?? null,
                    'type' => $data['type'] ?? null,
                ]));

                self::ouvrir($livewire, $url, ($arguments['format'] ?? 'pdf') === 'xlsx');
            });
    }

    /* ---------------------------------- État de stock ---------------------------------- */

    private function actionEtatStock(): Action
    {
        return Action::make('etat_stock')
            ->label('État de stock')
            ->icon(Heroicon::OutlinedDocumentChartBar)
            ->color('gray')
            ->visible(fn () => Gate::allows('viewAny', Produit::class))
            ->modalHeading('État de stock')
            ->modalDescription('Quantités et valeur au CUMP, regroupées par catégorie.')
            ->modalSubmitActionLabel('Ouvrir en PDF')
            ->extraModalFooterActions(fn (Action $action) => [
                $action->makeModalSubmitAction('xlsx', arguments: ['format' => 'xlsx'])
                    ->label('Télécharger en Excel')
                    ->color('success'),
            ])
            ->schema([
                DatePicker::make('date')->label('Situation au')
                    ->helperText('Une date passée reconstitue le stock à partir du journal des mouvements.')
                    ->default(now())->maxDate(now())->required()->native(false)->displayFormat('d/m/Y'),

                Select::make('categorie')->label('Catégorie')
                    ->options(fn () => CategorieProduit::orderBy('nom')->pluck('nom', 'id')->all())
                    ->placeholder('Toutes')->native(false),

                Toggle::make('sous_seuil')->label('Produits à réapprovisionner uniquement'),

                Toggle::make('masquer_zero')->label('Masquer les produits sans stock'),
            ])
            ->action(function (array $data, array $arguments, $livewire) {
                $url = route('stock.rapport.etat', array_filter([
                    'format' => $arguments['format'] ?? 'pdf',
                    'date' => $data['date'] ?? null,
                    'categorie' => $data['categorie'] ?? null,
                    'sous_seuil' => ! empty($data['sous_seuil']) ? 1 : null,
                    'masquer_zero' => ! empty($data['masquer_zero']) ? 1 : null,
                ]));

                self::ouvrir($livewire, $url, ($arguments['format'] ?? 'pdf') === 'xlsx');
            });
    }

    /** PDF : nouvel onglet. Excel : téléchargement direct (la page ne change pas, le fichier est un « attachment »). */
    private static function ouvrir($livewire, string $url, bool $telechargement): void
    {
        $url = json_encode($url);

        $livewire->js($telechargement
            ? "window.location.href = {$url};"
            : "window.open({$url}, '_blank');");
    }

    private static function mois(): array
    {
        return [1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril', 5 => 'Mai', 6 => 'Juin',
            7 => 'Juillet', 8 => 'Août', 9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'];
    }

    private static function annees(): array
    {
        return collect(range(now()->year, 2020))->mapWithKeys(fn ($a) => [$a => (string) $a])->all();
    }
}
