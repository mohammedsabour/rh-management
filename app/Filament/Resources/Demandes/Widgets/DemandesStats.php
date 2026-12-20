<?php

namespace App\Filament\Resources\Demandes\Widgets;

use App\Filament\Resources\Demandes\Pages\ListDemandes;
use App\Models\BonSortieLigne;
use App\Models\Demande;
use App\Support\Format;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Database\Eloquent\Builder;

/**
 * Statistiques de la liste des demandes (elles suivent les filtres et la recherche du tableau).
 * « Valeur d'une demande » = valeur des produits réellement livrés (bons de sortie validés, au CUMP figé de chaque ligne).
 */
class DemandesStats extends BaseWidget
{
    use InteractsWithPageTable;

    protected ?string $pollingInterval = null;

    private const LIVREES = ['livree', 'cloturee', 'partiellement_livree'];

    protected function getTablePage(): string
    {
        return ListDemandes::class;
    }

    private function demandes(): Builder
    {
        $ids = (clone $this->getPageTableQuery())
            ->reorder()
            ->setEagerLoads([])
            ->select('demandes.id');

        return Demande::query()->whereIn('demandes.id', $ids);
    }

    protected function getStats(): array
    {
        $fin = now();
        $debut = $fin->copy()->subMonths(11)->startOfMonth();

        $parMois = fn (Builder $requete): array => Trend::query($requete)
            ->dateColumn('date_demande')
            ->between(start: $debut, end: $fin)
            ->perMonth()
            ->count()
            ->map(fn (TrendValue $v) => $v->aggregate)
            ->toArray();

        $total = $this->demandes()->count();
        $nombreLivrees = $this->demandes()->whereIn('statut', self::LIVREES)->count();

        $valeurLivree = BonSortieLigne::query()
            ->selectRaw('coalesce(sum(bon_sortie_lignes.quantite * bon_sortie_lignes.cout_unitaire), 0)')
            ->join('bons_sortie', 'bons_sortie.id', '=', 'bon_sortie_lignes.bon_sortie_id')
            ->whereColumn('bons_sortie.demande_id', 'demandes.id')
            ->where('bons_sortie.statut', 'valide');

        $livrees = $this->demandes()
            ->whereIn('statut', self::LIVREES)
            ->select('demandes.date_demande')
            ->selectSub($valeurLivree, 'valeur_livree')
            ->get();

        $moyenne = $livrees->isEmpty() ? 0.0 : (float) $livrees->avg(fn ($d) => (float) $d->valeur_livree);
        $valeurTotale = (float) $livrees->sum(fn ($d) => (float) $d->valeur_livree);

        $moyennesParMois = $livrees
            ->groupBy(fn ($d) => $d->date_demande->format('Y-m'))
            ->map(fn ($g) => round((float) $g->avg(fn ($d) => (float) $d->valeur_livree), 2));

        $courbeMoyenne = [];
        for ($mois = $debut->copy(); $mois->lessThanOrEqualTo($fin); $mois->addMonthNoOverflow()) {
            $courbeMoyenne[] = $moyennesParMois->get($mois->format('Y-m'), 0);
        }

        return [
            Stat::make('Demandes', $total)
                ->description('12 derniers mois')
                ->chart($parMois($this->demandes()))
                ->color('primary'),

            Stat::make('Demandes livrées', $nombreLivrees)
                ->description($total > 0 ? round($nombreLivrees / $total * 100) . ' % des demandes' : '—')
                ->chart($parMois($this->demandes()->whereIn('statut', self::LIVREES)))
                ->color('success'),

            Stat::make('Valeur moyenne des demandes livrées', Format::da($moyenne))
                ->description('Valeur totale livrée : ' . Format::da($valeurTotale))
                ->chart($courbeMoyenne)
                ->color('info'),
        ];
    }
}