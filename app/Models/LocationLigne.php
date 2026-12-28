<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class LocationLigne extends Model
{
    protected $table = 'location_lignes';

    public const MODES = [
        'forfait' => 'Forfait (durée prévue)',
        'jour' => 'Par jour',
    ];

    protected $fillable = ['location_id', 'equipement_id', 'mode_tarif', 'tarif'];

    protected function casts(): array
    {
        return [
            'tarif' => 'decimal:2',
            'montant_prevu' => 'decimal:2',
            'montant_final' => 'decimal:2',
            'indemnite' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // Les lignes (équipement, mode, tarif) ne se modifient qu'en brouillon.
        // Les colonnes de remise / retour (etat_*, montant_*, indemnite…) restent écrites par Location.
        static::creating(fn (self $l) => $l->exigerBrouillon());
        static::deleting(fn (self $l) => $l->exigerBrouillon());
        static::updating(function (self $l) {
            if ($l->isDirty(['equipement_id', 'mode_tarif', 'tarif', 'location_id'])) {
                $l->exigerBrouillon();
            }
        });
    }

    private function exigerBrouillon(): void
    {
        if ($this->location()->value('statut') !== 'brouillon') {
            throw new LogicException('Les lignes ne se modifient que tant que la location est un brouillon.');
        }
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function equipement(): BelongsTo
    {
        return $this->belongsTo(Equipement::class);
    }

    /** Forfait : montant fixe pour la durée prévue. Par jour : tarif × nombre de jours. */
    public static function calculer(string $mode, float $tarif, int $jours): float
    {
        return round($mode === 'jour' ? $tarif * $jours : $tarif, 2);
    }

    /** Montant prévu : figé à la remise, sinon estimé d'après les dates de l'en-tête. */
    public function getMontantEstimeAttribute(): float
    {
        return $this->montant_prevu !== null
            ? (float) $this->montant_prevu
            : self::calculer($this->mode_tarif, (float) $this->tarif, $this->location->jours_prevus);
    }

    /** Montant dû pour cette ligne : final + indemnité après retour, sinon prévu. */
    public function getMontantDuAttribute(): float
    {
        return $this->montant_final !== null
            ? round((float) $this->montant_final + (float) $this->indemnite, 2)
            : $this->montant_estime;
    }
}