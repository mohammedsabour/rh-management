<?php

namespace App\Http\Controllers;

use App\Models\CategorieProduit;
use App\Models\MouvementStock;
use App\Models\Produit;
use App\Support\ExcelSimple;
use App\Support\Format;
use App\Support\PvRecolementPdf;
use App\Support\RapportsStock;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * États du module Stock, en PDF (arabe, même en-tête que les autres documents) et en Excel.
 *  - GET /stock/rapports/etat-stock?format=pdf|xlsx&date=&categorie=&sous_seuil=1&masquer_zero=1
 *  - GET /stock/rapports/journal?format=pdf|xlsx&periode=mois_courant|mois_precedent|mois|annee|personnalisee
 *        &mois=&annee=&du=&au=&produit=&categorie=&type=
 */
class StockRapportController extends Controller
{
    public function etat(Request $request)
    {
        Gate::authorize('viewAny', Produit::class);

        $v = $request->validate([
            'format' => ['required', Rule::in(['pdf', 'xlsx'])],
            'date' => ['nullable', 'date'],
            'categorie' => ['nullable', 'integer', 'exists:categories_produits,id'],
            'sous_seuil' => ['nullable', 'boolean'],
            'masquer_zero' => ['nullable', 'boolean'],
        ]);

        $etat = RapportsStock::etat(
            isset($v['date']) ? Carbon::parse($v['date']) : null,
            $v['categorie'] ?? null,
            (bool) ($v['sous_seuil'] ?? false),
            (bool) ($v['masquer_zero'] ?? false),
        );

        $date = $etat['date'];
        $categorie = isset($v['categorie']) ? CategorieProduit::find($v['categorie'])?->nom : null;
        $fichier = 'etat-stock-' . $date->format('Y-m-d');

        if ($v['format'] === 'xlsx') {
            $lignes = [];
            foreach ($etat['groupes'] as $g) {
                foreach ($g['lignes'] as $l) {
                    $lignes[] = [$l['categorie'], $l['code'], $l['designation'], $l['unite'], $l['stock'], $l['seuil'], $l['cump'], $l['valeur']];
                }
            }

            return ExcelSimple::telecharger($fichier . '.xlsx', [[
                'nom' => 'État de stock',
                'titres' => array_values(array_filter([
                    'État de stock au ' . $date->format('d/m/Y'),
                    config('recolement.chambre'),
                    $categorie ? 'Catégorie : ' . $categorie : null,
                    ! empty($v['sous_seuil']) ? 'Produits à réapprovisionner uniquement' : null,
                ])),
                'entetes' => ['Catégorie', 'Code', 'Désignation', 'Unité', 'Quantité', "Seuil d'alerte", 'CUMP (DA)', 'Valeur (DA)'],
                'lignes' => $lignes,
                'totaux' => [['', '', '', '', '', '', 'Valeur totale', $etat['total']]],
                'formats' => [4 => '#,##0', 5 => '#,##0', 6 => '#,##0.00', 7 => '#,##0.00'],
            ]]);
        }

        $groupes = collect($etat['groupes'])->map(fn (array $g) => [
            'categorie' => $g['categorie'],
            'total' => Format::nombre($g['total']),
            'lignes' => collect($g['lignes'])->map(fn (array $l) => $l + [
                'cump_f' => Format::nombre($l['cump']),
                'valeur_f' => Format::nombre($l['valeur']),
            ])->all(),
        ])->all();

        return PvRecolementPdf::rendre('stock.pdf.etat-stock', [
            'groupes' => $groupes,
            'total' => Format::nombre($etat['total']),
            'nombre' => $etat['nombre'],
            'dateSituation' => PvRecolementPdf::date($date),
            'categorie' => $categorie,
            'sousSeuil' => ! empty($v['sous_seuil']),
            'numeroDoc' => null,
            'dateRedaction' => PvRecolementPdf::date(now()),
        ], $fichier . '.pdf', 'حالة المخزون');
    }

    public function journal(Request $request)
    {
        Gate::authorize('viewAny', MouvementStock::class);

        $v = $request->validate([
            'format' => ['required', Rule::in(['pdf', 'xlsx'])],
            'periode' => ['nullable', Rule::in(['mois_courant', 'mois_precedent', 'mois', 'annee', 'personnalisee'])],
            'mois' => ['nullable', 'integer', 'between:1,12'],
            'annee' => ['nullable', 'integer', 'between:2000,2100'],
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date'],
            'produit' => ['nullable', 'integer', 'exists:produits,id'],
            'categorie' => ['nullable', 'integer', 'exists:categories_produits,id'],
            'type' => ['nullable', Rule::in(array_keys(MouvementStock::TYPES))],
        ]);

        try {
            [$du, $au, $libelle] = RapportsStock::periode($v);
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        $journal = RapportsStock::journal($du, $au, $v['produit'] ?? null, $v['categorie'] ?? null, $v['type'] ?? null);
        $fichier = 'journal-stock-' . $du->format('Y-m-d') . '_' . $au->format('Y-m-d');

        if ($v['format'] === 'xlsx') {
            $lignes = array_map(fn (array $m) => [
                $m['date']->format('d/m/Y H:i'),
                $m['produit'],
                $m['unite'],
                MouvementStock::TYPES[$m['type']] ?? $m['type'],
                $m['entree'],
                $m['sortie'],
                $m['cout'],
                $m['valeur'],
                $m['solde'],
                $m['motif'],
                $m['par'],
            ], $journal['mouvements']);

            $synthese = array_map(fn (array $s) => [
                $s['categorie'], $s['produit'], $s['unite'], $s['debut'], $s['entrees'], $s['sorties'], $s['fin'],
                $s['valeur_entrees'], $s['valeur_sorties'],
            ], $journal['synthese']);

            return ExcelSimple::telecharger($fichier . '.xlsx', [
                [
                    'nom' => 'Journal',
                    'titres' => ['Journal des mouvements de stock', config('recolement.chambre'), $libelle],
                    'entetes' => ['Date', 'Produit', 'Unité', 'Type', 'Entrée (qté)', 'Sortie (qté)', 'Coût unitaire (DA)', 'Valeur (DA)', 'Solde', 'Motif / référence', 'Par'],
                    'lignes' => $lignes,
                    'totaux' => [
                        ['', '', '', '', '', '', "Total des entrées", $journal['total_entrees'], '', '', ''],
                        ['', '', '', '', '', '', 'Total des sorties', $journal['total_sorties'], '', '', ''],
                    ],
                    'formats' => [4 => '#,##0', 5 => '#,##0', 6 => '#,##0.00', 7 => '#,##0.00', 8 => '#,##0'],
                ],
                [
                    'nom' => 'Synthèse par produit',
                    'titres' => ['Synthèse par produit', $libelle],
                    'entetes' => ['Catégorie', 'Produit', 'Unité', 'Stock début', 'Entrées', 'Sorties', 'Stock fin', 'Valeur des entrées (DA)', 'Valeur des sorties (DA)'],
                    'lignes' => $synthese,
                    'formats' => [3 => '#,##0', 4 => '#,##0', 5 => '#,##0', 6 => '#,##0', 7 => '#,##0.00', 8 => '#,##0.00'],
                ],
            ]);
        }

        $mouvements = array_map(fn (array $m, int $i) => [
            'n' => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
            'date' => $m['date']->format('Y/m/d H:i'),
            'produit' => $m['produit'],
            'type' => RapportsStock::TYPES_AR[$m['type']] ?? $m['type'],
            'entree' => $m['entree'],
            'sortie' => $m['sortie'],
            'cout' => Format::nombre($m['cout']),
            'valeur' => Format::nombre($m['valeur']),
            'solde' => $m['solde'],
            'motif' => $m['motif'],
        ], $journal['mouvements'], array_keys($journal['mouvements']));

        $synthese = array_map(fn (array $s) => $s + [
            'valeur_entrees_f' => Format::nombre($s['valeur_entrees']),
            'valeur_sorties_f' => Format::nombre($s['valeur_sorties']),
        ], $journal['synthese']);

        return PvRecolementPdf::rendre('stock.pdf.journal-mouvements', [
            'mouvements' => $mouvements,
            'synthese' => $synthese,
            'totalEntrees' => Format::nombre($journal['total_entrees']),
            'totalSorties' => Format::nombre($journal['total_sorties']),
            'periodeAr' => 'من ' . PvRecolementPdf::date($du) . ' إلى ' . PvRecolementPdf::date($au),
            'numeroDoc' => null,
            'dateRedaction' => PvRecolementPdf::date(now()),
            'largeur' => 250,
        ], $fichier . '.pdf', 'سجل حركات المخزون', null, 'L');
    }
}
