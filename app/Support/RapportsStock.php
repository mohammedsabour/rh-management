<?php

namespace App\Support;

use App\Models\MouvementStock;
use App\Models\Produit;
use Carbon\Carbon;
use InvalidArgumentException;

/** Données des états du module Stock (état de stock à une date, journal des mouvements sur une période). */
class RapportsStock
{
    public const TYPES_AR = [
        'entree' => 'دخول',
        'sortie' => 'خروج',
        'retour' => 'إرجاع',
        'ajustement' => 'تسوية',
        'annulation_entree' => 'إلغاء دخول',
    ];

    /**
     * État de stock : aujourd'hui (caches du produit) ou à une date passée (reconstitué depuis le journal).
     *
     * @return array{date: Carbon, groupes: array, total: float, nombre: int}
     */
    public static function etat(?Carbon $date = null, ?int $categorieId = null, bool $sousSeuil = false, bool $masquerZero = false): array
    {
        $date = ($date ?? today())->copy()->startOfDay();
        $courant = $date->greaterThanOrEqualTo(today());

        $derniers = collect();

        if (! $courant) {
            $ids = MouvementStock::query()
                ->selectRaw('max(id) as id')
                ->where('created_at', '<=', $date->copy()->endOfDay())
                ->groupBy('produit_id')
                ->pluck('id');

            $derniers = MouvementStock::whereIn('id', $ids)->get()->keyBy('produit_id');
        }

        $lignes = Produit::with('categorie')
            ->when($categorieId, fn ($q) => $q->where('categorie_produit_id', $categorieId))
            ->get()
            ->map(function (Produit $p) use ($courant, $derniers) {
                $stock = $courant ? $p->stock_actuel : (int) ($derniers[$p->id]->solde_apres ?? 0);
                $cump = $courant ? (float) $p->cump : (float) ($derniers[$p->id]->cump_apres ?? 0);

                return [
                    'categorie' => $p->categorie->nom,
                    'code' => $p->code,
                    'designation' => $p->designation,
                    'unite' => $p->unite,
                    'actif' => $p->actif,
                    'stock' => $stock,
                    'cump' => $cump,
                    'valeur' => round($stock * $cump, 2),
                    'seuil' => $p->seuil_alerte,
                    'sous_seuil' => $p->seuil_alerte > 0 && $stock <= $p->seuil_alerte,
                ];
            })
            ->filter(fn (array $l) => $l['actif'] || $l['stock'] > 0)
            ->when($sousSeuil, fn ($c) => $c->filter(fn (array $l) => $l['sous_seuil']))
            ->when($masquerZero, fn ($c) => $c->filter(fn (array $l) => $l['stock'] > 0))
            ->sortBy([['categorie', 'asc'], ['designation', 'asc']])
            ->values();

        $groupes = $lignes->groupBy('categorie')->map(fn ($g, $categorie) => [
            'categorie' => $categorie,
            'lignes' => $g->values()->all(),
            'total' => round($g->sum('valeur'), 2),
        ])->values()->all();

        return [
            'date' => $date,
            'groupes' => $groupes,
            'total' => round($lignes->sum('valeur'), 2),
            'nombre' => $lignes->count(),
        ];
    }

    /**
     * Résout la période demandée.
     *
     * @param  array{periode?: ?string, mois?: mixed, annee?: mixed, du?: ?string, au?: ?string}  $p
     * @return array{0: Carbon, 1: Carbon, 2: string} début, fin, libellé français
     */
    public static function periode(array $p): array
    {
        $type = $p['periode'] ?? 'mois_courant';
        $annee = (int) ($p['annee'] ?? now()->year);

        [$du, $au] = match ($type) {
            'mois_courant' => [now()->startOfMonth(), now()->endOfMonth()],
            'mois_precedent' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'mois' => [
                Carbon::create($annee, max(1, min(12, (int) ($p['mois'] ?? 1))), 1)->startOfMonth(),
                Carbon::create($annee, max(1, min(12, (int) ($p['mois'] ?? 1))), 1)->endOfMonth(),
            ],
            'annee' => [Carbon::create($annee, 1, 1)->startOfYear(), Carbon::create($annee, 1, 1)->endOfYear()],
            'personnalisee' => [
                Carbon::parse($p['du'] ?? throw new InvalidArgumentException('La date de début est obligatoire.'))->startOfDay(),
                Carbon::parse($p['au'] ?? throw new InvalidArgumentException('La date de fin est obligatoire.'))->endOfDay(),
            ],
            default => throw new InvalidArgumentException('Période inconnue.'),
        };

        if ($du->greaterThan($au)) {
            throw new InvalidArgumentException('La date de début doit précéder la date de fin.');
        }

        return [$du, $au, 'Du ' . $du->format('d/m/Y') . ' au ' . $au->format('d/m/Y')];
    }

    /**
     * Journal des mouvements d'une période + synthèse par produit.
     *
     * @return array{mouvements: array, synthese: array, total_entrees: float, total_sorties: float}
     */
    public static function journal(Carbon $du, Carbon $au, ?int $produitId = null, ?int $categorieId = null, ?string $type = null): array
    {
        $tous = MouvementStock::with(['produit.categorie', 'utilisateur'])
            ->whereBetween('created_at', [$du->copy()->startOfDay(), $au->copy()->endOfDay()])
            ->when($produitId, fn ($q) => $q->where('produit_id', $produitId))
            ->when($categorieId, fn ($q) => $q->whereHas('produit', fn ($p) => $p->where('categorie_produit_id', $categorieId)))
            ->orderBy('id')
            ->get();

        $liste = $type ? $tous->where('type', $type)->values() : $tous;

        $mouvements = $liste->map(fn (MouvementStock $m) => [
            'date' => $m->created_at,
            'produit' => $m->produit->designation,
            'unite' => $m->produit->unite,
            'type' => $m->type,
            'entree' => $m->quantite > 0 ? $m->quantite : null,
            'sortie' => $m->quantite < 0 ? -$m->quantite : null,
            'cout' => $m->cout_unitaire,
            'valeur' => $m->valeur,
            'solde' => $m->solde_apres,
            'motif' => $m->motif,
            'par' => $m->utilisateur ? trim($m->utilisateur->prenom . ' ' . $m->utilisateur->nom) : '',
        ])->all();

        // Synthèse par produit : sur tous les types, pour que stock de début et de fin restent exacts
        $synthese = $tous->groupBy('produit_id')->map(function ($g) {
            $premier = $g->first();
            $dernier = $g->last();

            return [
                'categorie' => $premier->produit->categorie->nom,
                'produit' => $premier->produit->designation,
                'unite' => $premier->produit->unite,
                'debut' => $premier->solde_apres - $premier->quantite,
                'entrees' => (int) $g->where('quantite', '>', 0)->sum('quantite'),
                'sorties' => (int) abs($g->where('quantite', '<', 0)->sum('quantite')),
                'fin' => $dernier->solde_apres,
                'valeur_entrees' => round($g->where('valeur', '>', 0)->sum('valeur'), 2),
                'valeur_sorties' => round(abs($g->where('valeur', '<', 0)->sum('valeur')), 2),
            ];
        })->sortBy([['categorie', 'asc'], ['produit', 'asc']])->values()->all();

        return [
            'mouvements' => $mouvements,
            'synthese' => $synthese,
            'total_entrees' => round($liste->where('valeur', '>', 0)->sum('valeur'), 2),
            'total_sorties' => round(abs($liste->where('valeur', '<', 0)->sum('valeur')), 2),
        ];
    }
}
