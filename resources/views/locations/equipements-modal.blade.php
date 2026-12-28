{{-- Tableau des équipements d'une location (contenu de la fenêtre « Voir la liste des équipements »). Styles en ligne : indépendant du thème. --}}
<style>
    .lt-tbl { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
    .lt-tbl th, .lt-tbl td { padding: 0.5rem 0.6rem; border-bottom: 1px solid rgba(128, 128, 128, .3); text-align: left; vertical-align: top; }
    .lt-tbl th { font-weight: 600; white-space: nowrap; }
    .lt-tbl td.r, .lt-tbl th.r { text-align: right; white-space: nowrap; }
    .lt-tbl tfoot td { font-weight: 600; border-top: 2px solid rgba(128, 128, 128, .5); border-bottom: none; }
    .lt-tbl .petit { font-size: 0.75rem; opacity: .7; }
    .lt-wrap { overflow-x: auto; }
</style>

<div class="lt-wrap">
    <table class="lt-tbl">
        <thead>
            <tr>
                <th>#</th>
                <th>Équipement</th>
                <th>Tarif</th>
                <th>État sortie → retour</th>
                <th class="r">Montant</th>
                <th>Observation</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lignes as $i => $l)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>
                        {{ $l->equipement->designation }}
                        <div class="petit">{{ $l->equipement->code_barre }} · {{ $l->equipement->numero_inventaire }}</div>
                    </td>
                    <td>{{ \App\Support\Format::da($l->tarif) }}{{ $l->mode_tarif === 'jour' ? ' / jour' : ' (forfait)' }}</td>
                    <td>{{ \App\Models\Equipement::ETATS[$l->etat_sortie] ?? '—' }} → {{ \App\Models\Equipement::ETATS[$l->etat_retour] ?? '—' }}</td>
                    <td class="r">
                        {{ \App\Support\Format::da($l->montant_du) }}
                        @if ((float) $l->indemnite > 0)
                            <div class="petit">dont indemnité {{ \App\Support\Format::da($l->indemnite) }}</div>
                        @endif
                    </td>
                    <td>{{ $l->observation_retour ?: '—' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="r">{{ $lignes->count() }} équipement{{ $lignes->count() > 1 ? 's' : '' }} — {{ $location->statut === 'terminee' ? 'Total dû' : 'Total prévu' }}</td>
                <td class="r">{{ \App\Support\Format::da($location->total_du) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>
