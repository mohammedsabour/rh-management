<?php

namespace App\Http\Controllers;

use App\Models\Reforme;
use App\Models\ReformeEquipement;
use App\Support\PvRecolementPdf;
use Illuminate\Support\Facades\Auth;

/**
 * Procès-verbal de la commission de réforme (arabe).
 */
class PvReformeController extends Controller
{
    public function __invoke(Reforme $reforme)
    {
        $user = Auth::user();

        $autorise = $user->hasRole('admin')
            || $reforme->cree_par === $user->id
            || ($reforme->est_termine && $reforme->estPresident($user->id));

        abort_unless($autorise, 403);

        $reforme->load('membres.user');

        $membres = $reforme->membres
            ->sortBy(fn ($m) => $m->role === 'president' ? 0 : 1)
            ->map(fn ($m) => PvRecolementPdf::nomAr($m->user))
            ->values();

        $decisionsAr = [
            'reforme' => 'الموافقة على الإعدام',
            'refuse' => 'الإبقاء في الممتلكات',
        ];

        $lignes = $reforme->lignes()->with('equipement.categorie')->get()
            ->sortBy(fn (ReformeEquipement $l) => $l->equipement->numero_inventaire, SORT_NATURAL)
            ->values();

        $rows = $lignes->map(fn (ReformeEquipement $l, int $i) => [
            'n' => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
            'designation' => $l->equipement->designation,
            'inventaire' => $l->equipement->numero_inventaire,
            'date' => $l->equipement->date_acquisition?->format('Y/m/d') ?? '—',
            'valeur' => $l->equipement->prix_acquisition !== null
                ?  $l->equipement->prix_acquisition
                : '—',
            'decision' => $decisionsAr[$l->decision] ?? 'لم يُفصل فيه',
            'remarque' => $l->remarque ?? '',
        ]);

        $debut = $lignes->pluck('decide_le')->filter()->min();

        return PvRecolementPdf::rendre('recolement.pv-reforme', [
            'reforme' => $reforme,
            'membres' => $membres,
            'rows' => $rows,
            'resume' => [
                'total' => $lignes->count(),
                'reformes' => $lignes->where('decision', 'reforme')->count(),
                'refuses' => $lignes->where('decision', 'refuse')->count(),
            ],
            'dateDecision' => PvRecolementPdf::date($reforme->decision_date),
            'dateReunion' => PvRecolementPdf::date($debut),
            'dateRedaction' => PvRecolementPdf::date($reforme->termine_le ?? now()),
        ], $reforme->est_termine ? 'pv-reforme.pdf' : 'apercu-pv-reforme.pdf',
            'محضر لجنة إعدام الممتلكات',
            $reforme->est_termine ? null : 'مسودة - غير معتمد');
    }
}
