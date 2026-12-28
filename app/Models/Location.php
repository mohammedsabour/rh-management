<?php

namespace App\Models;

use App\Support\CodeBarre;
use App\Support\NumeroDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;

/**
 * Une location = une décharge : un locataire externe, une période, plusieurs équipements (lignes) avec leur tarif.
 * Cycle : brouillon → (remise) en_cours → (retour TOTAL) terminee ; annulation possible uniquement en brouillon.
 * Le statut des équipements ne change que par remettre() / enregistrerRetour(), dans une transaction, équipements verrouillés.
 */
class Location extends Model
{
    public const STATUTS = [
        'brouillon' => 'Brouillon',
        'en_cours' => 'En cours',
        'terminee' => 'Terminée',
        'annulee' => 'Annulée',
    ];

    protected $fillable = ['locataire_id', 'objet', 'date_debut', 'date_fin_prevue', 'observations', 'cree_par'];

    protected $attributes = ['statut' => 'brouillon'];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin_prevue' => 'date',
            'date_retour' => 'date',
            'locataire_snapshot' => 'array',
            'remise_le' => 'datetime',
            'retour_enregistre_le' => 'datetime',
            'barcode_generated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // En-tête figé une fois la location remise (statut et colonnes de remise/retour passent par les méthodes ci-dessous).
        static::updating(function (self $l) {
            if ($l->getOriginal('statut') !== 'brouillon' && $l->isDirty(['locataire_id', 'date_debut', 'date_fin_prevue'])) {
                throw new LogicException("Les informations d'une location remise ne se modifient plus.");
            }
        });
    }

    /* ===================== Relations ===================== */

    public function locataire(): BelongsTo
    {
        return $this->belongsTo(Locataire::class);
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LocationLigne::class);
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(PaiementLocation::class)->latest('date_paiement');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    /* ===================== Calculs ===================== */

    /** Nombre de jours, bornes incluses (sortie le 10, retour le 12 = 3 jours), minimum 1. */
    public static function nbJours(Carbon|string $debut, Carbon|string $fin): int
    {
        $debut = Carbon::parse($debut)->startOfDay();
        $fin = Carbon::parse($fin)->startOfDay();

        return max(1, (int) $debut->diffInDays($fin) + 1);
    }

    public function getJoursPrevusAttribute(): int
    {
        return self::nbJours($this->date_debut, $this->date_fin_prevue);
    }

    public function getJoursReelsAttribute(): ?int
    {
        return $this->date_retour ? self::nbJours($this->date_debut, $this->date_retour) : null;
    }

    /** Total prévu (estimation tant que brouillon, figé après la remise). */
    public function getTotalPrevuAttribute(): float
    {
        $jours = $this->jours_prevus;

        return round($this->lignes->sum(fn (LocationLigne $l) => $l->montant_prevu !== null
            ? (float) $l->montant_prevu
            : LocationLigne::calculer($l->mode_tarif, (float) $l->tarif, $jours)), 2);
    }

    /** Total dû : réel (location + indemnités) une fois terminée, sinon le prévu. */
    public function getTotalDuAttribute(): float
    {
        return $this->statut === 'terminee'
            ? round($this->lignes->sum(fn (LocationLigne $l) => $l->montant_du), 2)
            : $this->total_prevu;
    }

    public function getMontantPayeAttribute(): float
    {
        // `paye_valide` : withSum() de la liste, évite une requête par ligne
        $paye = array_key_exists('paye_valide', $this->attributes)
            ? (float) $this->attributes['paye_valide']
            : (float) $this->paiements()->valides()->sum('montant');

        return round($paye, 2);
    }

    public function getResteAPayerAttribute(): float
    {
        return max(0, round($this->total_du - $this->montant_paye, 2));
    }

    public function getEstEnRetardAttribute(): bool
    {
        return $this->statut === 'en_cours' && $this->date_fin_prevue->lt(today());
    }

    /* ===================== Remise ===================== */

    /**
     * Remet le matériel : verrouille les équipements, vérifie qu'ils sont louables et disponibles, les passe à « loué »,
     * fige l'état de sortie, les montants prévus, l'identité du locataire, le numéro et le code-barres de la décharge.
     */
    public function remettre(int $userId): void
    {
        DB::transaction(function () use ($userId) {
            $loc = static::query()->lockForUpdate()->findOrFail($this->id);

            if ($loc->statut !== 'brouillon') {
                throw new RuntimeException('Seul un brouillon peut être remis.');
            }

            $lignes = $loc->lignes()->get();
            if ($lignes->isEmpty()) {
                throw new RuntimeException('Ajoutez au moins un équipement à la location.');
            }

            $equipements = Equipement::query()
                ->whereIn('id', $lignes->pluck('equipement_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $jours = self::nbJours($loc->date_debut, $loc->date_fin_prevue);

            foreach ($lignes as $ligne) {
                $eq = $equipements[$ligne->equipement_id] ?? throw new RuntimeException('Un des équipements est introuvable.');
                $nom = "« {$eq->designation} » ({$eq->code_barre})";

                if ($eq->nature !== 'location') {
                    throw new RuntimeException("{$nom} n'est pas destiné à la location.");
                }
                if ($eq->statut !== 'en_stock') {
                    throw new RuntimeException("{$nom} n'est pas disponible (statut : " . (Equipement::STATUTS[$eq->statut] ?? $eq->statut) . ').');
                }
                if (! isset(LocationLigne::MODES[$ligne->mode_tarif]) || (float) $ligne->tarif < 0) {
                    throw new RuntimeException("Tarif invalide pour {$nom}.");
                }
            }

            foreach ($lignes as $ligne) {
                $eq = $equipements[$ligne->equipement_id];

                $ligne->forceFill([
                    'etat_sortie' => $eq->etat,
                    'montant_prevu' => LocationLigne::calculer($ligne->mode_tarif, (float) $ligne->tarif, $jours),
                ])->save();

                $eq->update(['statut' => 'loue']);
            }

            $loc->forceFill([
                'numero' => NumeroDocument::suivant('LOC', 'locations'),
                'statut' => 'en_cours',
                'locataire_snapshot' => $loc->locataire->only(['nom', 'prenom', 'poste', 'organisme', 'telephone', 'adresse']),
                'remis_par' => $userId,
                'remise_le' => now(),
            ] + CodeBarre::nouveau())->save();

            $this->refresh();
        });
    }

    /* ===================== Retour (total) ===================== */

    /**
     * Retour TOTAL : tous les équipements reviennent en même temps, chacun avec son état constaté.
     *
     * @param array<int, array{etat: string, observation?: ?string, indemnite?: float|int|string|null}> $retours  indexé par id de ligne
     *
     * Par jour : facturé sur la durée RÉELLE (jusqu'au retour). Forfait : montant fixe pour la durée prévue,
     * sans supplément automatique en cas de retard (à traiter par l'indemnité si besoin).
     */
    public function enregistrerRetour(array $retours, Carbon|string $dateRetour, int $userId): void
    {
        $dateRetour = Carbon::parse($dateRetour)->startOfDay();

        DB::transaction(function () use ($retours, $dateRetour, $userId) {
            $loc = static::query()->lockForUpdate()->findOrFail($this->id);

            if ($loc->statut !== 'en_cours') {
                throw new RuntimeException('Seule une location en cours peut être retournée.');
            }
            if ($dateRetour->lt($loc->date_debut)) {
                throw new RuntimeException('La date de retour ne peut pas précéder la date de sortie.');
            }
            if ($dateRetour->gt(today())) {
                throw new RuntimeException('La date de retour ne peut pas être dans le futur.');
            }

            $lignes = $loc->lignes()->get();

            // Retour total : une réponse pour chaque ligne, aucune en trop
            if ($lignes->pluck('id')->sort()->values()->all() !== collect(array_keys($retours))->map(fn ($i) => (int) $i)->sort()->values()->all()) {
                throw new RuntimeException("Le retour est total : renseignez l'état de chaque équipement.");
            }

            $equipements = Equipement::query()
                ->whereIn('id', $lignes->pluck('equipement_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $jours = self::nbJours($loc->date_debut, $dateRetour);

            foreach ($lignes as $ligne) {
                $r = $retours[$ligne->id];
                $eq = $equipements[$ligne->equipement_id];

                if (! isset(Equipement::ETATS[$r['etat'] ?? null])) {
                    throw new RuntimeException("État constaté invalide pour « {$eq->designation} ».");
                }
                $indemnite = round((float) ($r['indemnite'] ?? 0), 2);
                if ($indemnite < 0) {
                    throw new RuntimeException("L'indemnité ne peut pas être négative.");
                }
                if ($eq->statut !== 'loue') {
                    throw new RuntimeException("« {$eq->designation} » n'est pas marqué comme loué : incohérence à corriger.");
                }

                $ligne->forceFill([
                    'etat_retour' => $r['etat'],
                    'observation_retour' => $r['observation'] ?? null,
                    'indemnite' => $indemnite,
                    'montant_final' => LocationLigne::calculer($ligne->mode_tarif, (float) $ligne->tarif, $jours),
                ])->save();

                $eq->update(['statut' => 'en_stock']);
            }

            $loc->forceFill([
                'statut' => 'terminee',
                'date_retour' => $dateRetour,
                'retour_par' => $userId,
                'retour_enregistre_le' => now(),
            ])->save();

            $this->refresh();
        });
    }

    /* ===================== Annulation ===================== */

    public function annuler(int $userId, string $motif): void
    {
        if (trim($motif) === '') {
            throw new RuntimeException("Le motif de l'annulation est obligatoire.");
        }

        DB::transaction(function () use ($userId, $motif) {
            $loc = static::query()->lockForUpdate()->findOrFail($this->id);

            if ($loc->statut !== 'brouillon') {
                throw new RuntimeException('Seul un brouillon peut être annulé.');
            }

            $loc->forceFill(['statut' => 'annulee', 'motif_annulation' => $motif, 'annule_par' => $userId])->save();
            $this->refresh();
        });
    }

    /* ===================== Paiements ===================== */

    /** Paiement partiel ou total ; jamais au-delà du reste à payer. */
    public function enregistrerPaiement(float $montant, Carbon|string $date, string $mode, ?string $reference, int $userId, ?string $observations = null): PaiementLocation
    {
        return DB::transaction(function () use ($montant, $date, $mode, $reference, $userId, $observations) {
            $loc = static::query()->lockForUpdate()->findOrFail($this->id);

            if (! in_array($loc->statut, ['en_cours', 'terminee'], true)) {
                throw new RuntimeException("Un paiement s'enregistre sur une location remise.");
            }
            if (! isset(PaiementLocation::MODES[$mode])) {
                throw new RuntimeException('Mode de paiement invalide.');
            }

            $montant = round($montant, 2);
            if ($montant <= 0) {
                throw new RuntimeException('Le montant doit être strictement positif.');
            }

            $loc->load('lignes');
            $reste = $loc->reste_a_payer;
            if ($montant > $reste) {
                throw new RuntimeException('Le montant dépasse le reste à payer (' . number_format($reste, 2, ',', ' ') . ' DA).');
            }

            $paiement = $loc->paiements()->create([
                'montant' => $montant,
                'date_paiement' => $date,
                'mode' => $mode,
                'reference' => $reference,
                'observations' => $observations,
                'recu_par' => $userId,
            ] + ['numero' => NumeroDocument::suivant('REC', 'paiements_location')]);

            return $paiement;
        });
    }
}