{{-- Détail financier d'une location (fenêtre « Voir le détail des montants »). Styles en ligne : indépendant du thème. --}}
@php
    use App\Support\Format;

    $terminee = $location->statut === 'terminee';
    $jours = $terminee ? $location->jours_reels : $location->jours_prevus;
    $totalLocation = $lignes->sum(fn ($l) => $terminee ? (float) $l->montant_final : $l->montant_estime);
    $totalIndemnites = $lignes->sum(fn ($l) => (float) $l->indemnite);
@endphp

<style>
    .mt-tbl { width: 100%; border-collapse: collapse; font-size: 0.85rem; margin-bottom: 1.25rem; }
    .mt-tbl th, .mt-tbl td { padding: 0.5rem 0.6rem; border-bottom: 1px solid rgba(128, 128, 128, .3); text-align: left; vertical-align: top; }
    .mt-tbl th { font-weight: 600; white-space: nowrap; }
    .mt-tbl .r { text-align: right; white-space: nowrap; }
    .mt-tbl tr.fort td { font-weight: 600; border-top: 2px solid rgba(128, 128, 128, .5); }
    .mt-tbl .petit { font-size: 0.75rem; opacity: .7; }
    .mt-tbl .barre { text-decoration: line-through; opacity: .6; }
    .mt-h { font-weight: 600; margin: 0 0 .4rem; }
    .mt-wrap { overflow-x: auto; }
</style>

<div class="mt-wrap">
    <p class="mt-h">Calcul par équipement
        <span class="petit">({{ $terminee ? 'durée réelle' : 'durée prévue' }} : {{ $jours }} jour{{ $jours > 1 ? 's' : '' }})</span>
    </p>
    <table class="mt-tbl">
        <thead>
            <tr>
                <th>Équipement</th>
                <th>Tarif</th>
                <th>Calcul</th>
                <th class="r">Location</th>
                <th class="r">Indemnité</th>
                <th class="r">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lignes as $l)
                <tr>
                    <td>{{ $l->equipement->designation }}<div class="petit">{{ $l->equipement->code_barre }}</div></td>
                    <td>{{ Format::da($l->tarif) }}{{ $l->mode_tarif === 'jour' ? ' / jour' : ' (forfait)' }}</td>
                    <td>{{ $l->mode_tarif === 'jour' ? $jours . ' j × ' . Format::da($l->tarif) : 'Forfait' }}</td>
                    <td class="r">{{ Format::da($terminee ? $l->montant_final : $l->montant_estime) }}</td>
                    <td class="r">{{ (float) $l->indemnite > 0 ? Format::da($l->indemnite) : '—' }}</td>
                    <td class="r">{{ Format::da($l->montant_du) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="mt-h">Récapitulatif</p>
    <table class="mt-tbl">
        <tr><td>Location ({{ $lignes->count() }} équipement{{ $lignes->count() > 1 ? 's' : '' }})</td><td class="r">{{ Format::da($totalLocation) }}</td></tr>
        @if ($totalIndemnites > 0)
            <tr><td>Indemnités (perte / détérioration)</td><td class="r">{{ Format::da($totalIndemnites) }}</td></tr>
        @endif
        <tr class="fort"><td>{{ $terminee ? 'Total dû' : 'Total prévu' }}</td><td class="r">{{ Format::da($location->total_du) }}</td></tr>
        <tr><td>Payé</td><td class="r">{{ Format::da($location->montant_paye) }}</td></tr>
        <tr class="fort"><td>Reste à payer</td><td class="r">{{ Format::da($location->reste_a_payer) }}</td></tr>
    </table>
    @unless ($terminee)
        <p class="petit" style="margin-top: -0.75rem; margin-bottom: 1.25rem;">
            Montants prévisionnels : le tarif « par jour » sera recalculé sur la durée réelle au retour du matériel.
        </p>
    @endunless

    <p class="mt-h">Paiements ({{ $paiements->count() }})</p>
    @if ($paiements->isEmpty())
        <p class="petit">Aucun paiement enregistré.</p>
    @else
        <table class="mt-tbl">
            <thead>
                <tr><th>Reçu</th><th>Date</th><th>Mode</th><th>Référence</th><th class="r">Montant</th></tr>
            </thead>
            <tbody>
                @foreach ($paiements as $p)
                    <tr class="{{ $p->est_annule ? 'barre' : '' }}">
                        <td>{{ $p->numero }}@if ($p->est_annule)<div class="petit">Annulé : {{ $p->motif_annulation }}</div>@endif</td>
                        <td>{{ $p->date_paiement->format('d/m/Y') }}</td>
                        <td>{{ \App\Models\PaiementLocation::MODES[$p->mode] ?? $p->mode }}</td>
                        <td>{{ $p->reference ?: '—' }}</td>
                        <td class="r">{{ Format::da($p->montant) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
