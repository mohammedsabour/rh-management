<?php

namespace App\Http\Controllers;

use App\Models\BonEntree;
use App\Models\BonSortie;
use App\Models\Demande;
use App\Support\CodeBarre;
use App\Support\Format;
use App\Support\PvRecolementPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StockPdfController extends Controller
{
    public function bonEntree(BonEntree $bonEntree)
    {
        Gate::authorize('view', $bonEntree);

        $bonEntree->load('lignes.produit');

        $lignes = $bonEntree->lignes->sortBy('id')->values()->map(fn ($l, int $i) => [
            'n' => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
            'produit' => $l->produit->code . ' — ' . $l->produit->designation,
            'unite' => $l->produit->unite,
            'quantite' => $l->quantite,
            'prix' => Format::nombre($l->prix_unitaire),
            'montant' => Format::nombre($l->quantite * $l->prix_unitaire),
        ]);

        $filigrane = match ($bonEntree->statut) {
            'brouillon' => 'مسودة',
            'annule' => 'ملغى',
            default => null,
        };

        return PvRecolementPdf::rendre('stock.pdf.bon-entree', [
            'bon' => $bonEntree,
            'lignes' => $lignes,
            'codeBarre' => CodeBarre::image($bonEntree->barcode_value),
            'total' => Format::nombre($bonEntree->total),
            'typeAr' => $bonEntree->type === 'stock_initial' ? 'مخزون ابتدائي' : 'استلام',
            'numeroDoc' => $bonEntree->numero ?: '——',
            'dateRedaction' => PvRecolementPdf::date($bonEntree->date_entree),
        ], 'bon-entree-' . ($bonEntree->numero ?: 'brouillon') . '.pdf', 'سند دخول المخزون', $filigrane);
    }

    public function demande(Request $request, Demande $demande)
    {
        Gate::authorize('view', $demande);

        $demande->load(['beneficiaire', 'lignes.produit']);

        $bonsQuery = $demande->bonsSortie()->with('lignes.produit')->orderBy('id');

        if ($request->filled('bon')) {
            $bonsQuery->whereKey($request->integer('bon'));
        } else {
            $bonsQuery->where('statut', 'valide');
        }

        $bons = $bonsQuery->get();

        abort_if($request->filled('bon') && $bons->isEmpty(), 404);

        $lignesDemande = $demande->lignes->sortBy('id')->values()->map(fn ($l, int $i) => [
            'n' => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
            'produit' => $l->produit->designation,
            'unite' => $l->produit->unite,
            'quantite' => $l->quantite_demandee,
        ]);

        $pagesBons = $bons->map(fn (BonSortie $bon) => [
            'bon' => $bon,
            'dateRedaction' => PvRecolementPdf::date($bon->date_sortie),
            'annule' => $bon->statut === 'annule',
            'codeBarre' => CodeBarre::image($bon->barcode_value),
            'total' => Format::nombre($bon->total),
            'lignes' => $bon->lignes->sortBy('id')->values()->map(fn ($l, int $i) => [
                'n' => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                'produit' => $l->produit->designation,
                'unite' => $l->produit->unite,
                'quantite' => $l->quantite,
                'prix' => Format::nombre($l->cout_unitaire),
                'montant' => Format::nombre($l->quantite * $l->cout_unitaire),
            ]),
        ]);

        $filigrane = $demande->statut === 'annulee' || ($request->filled('bon') && $bons->first()->statut === 'annule')
            ? 'ملغى'
            : null;

        return PvRecolementPdf::rendre('stock.pdf.demande-bon-sortie', [
            'demande' => $demande,
            'codeBarre' => CodeBarre::image($demande->barcode_value),
            'beneficiaire' => PvRecolementPdf::nomAr($demande->beneficiaire),
            'lignesDemande' => $lignesDemande,
            'pagesBons' => $pagesBons,
            'dateDemande' => PvRecolementPdf::date($demande->date_demande),
        ], 'demande-' . $demande->numero . '.pdf', 'طلب مواد استهلاكية وسند خروج', $filigrane);
    }
}