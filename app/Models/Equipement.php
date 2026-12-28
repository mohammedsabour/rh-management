<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class Equipement extends Model
{
    protected $table = 'equipements';

    public const ETATS = [
        'neuf'         => 'Neuf',
        'bon'          => 'Bon',
        'use'          => 'Usé',
        'degrade'      => 'Dégradé',
        'hors_service' => 'Hors service',
    ];

    public const STATUTS = [
        'en_stock'       => 'En stock',
        'loue'           => 'Loué',
        'affecte'        => 'Affecté',
        'en_maintenance' => 'En maintenance',
        'reforme'        => 'Réformé',
        'perdu'          => 'Perdu',
    ];

    public const NATURES = [
        'publique' => 'Publique (affectation)',
        'location' => 'Location',
    ];

    protected $attributes = [
        'etat' => 'neuf',
        'statut' => 'en_stock',
        'nature' => 'publique',
    ];

    protected $fillable = [
        'numero_inventaire', 'designation', 'categorie_id', 'nature',
        'marque', 'modele', 'numero_serie',
        'etat', 'statut', 'emplacement_id',
        'date_acquisition', 'prix_acquisition', 'reference_facture', 'date_fin_garantie',
        'photo', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'date_acquisition'  => 'date',
            'date_fin_garantie' => 'date',
            'prix_acquisition'  => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $equipement) {
            $prefixe = $equipement->categorie->code;
            $equipement->code_barre = sprintf('%s-%d-%06d', $prefixe, now()->year, $equipement->id);
            $equipement->saveQuietly();
        });

        static::updating(function (self $equipement) {
            if (! $equipement->isDirty('nature')) {
                return;
            }

            if (config('inventaire.nature_modifiable') && $equipement->getOriginal('statut') === 'en_stock') {
                return;
            }

            throw new LogicException("La nature d'un équipement ne peut pas être modifiée après sa création.");
        });
    }

    

    /* ---------- Relations ---------- */

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(CategorieEquipement::class, 'categorie_id');
    }

    public function emplacement(): BelongsTo
    {
        return $this->belongsTo(Emplacement::class);
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class)->latest('date_debut');
    }

    public function affectationEnCours(): HasOne
    {
        return $this->hasOne(Affectation::class)->whereNull('date_fin')->latestOfMany('date_debut');
    }

    public function lignesInventaire(): HasMany
    {
        return $this->hasMany(LigneInventaire::class);
    }

    public function lignesLocation(): HasMany
    {
        return $this->hasMany(LocationLigne::class);
    }

    public function ligneLocationEnCours(): HasOne
    {
        return $this->hasOne(LocationLigne::class)
            ->whereHas('location', fn (Builder $q) => $q->where('statut', 'en_cours'))
            ->latestOfMany();
    }
    
    /* ---------- Scopes ---------- */

    public function scopeStatut(Builder $query, string $statut): Builder
    {
        return $query->where('statut', $statut);
    }

    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('statut', 'en_stock');
    }

    public function scopeLouables(Builder $query): Builder
    {
        return $query->where('nature', 'location')->where('statut', 'en_stock');
    }

    public function scopeNature(Builder $query, string $nature): Builder
    {
        return $query->where('nature', $nature);
    }

    /* ---------- Utilitaires ---------- */

    public function scopeParCodeBarre(Builder $query, string $code): Builder
    {
        return $query->where('code_barre', trim($code));
    }

    public function getSousGarantieAttribute(): bool
    {
        return $this->date_fin_garantie !== null && $this->date_fin_garantie->isFuture();
    }
}