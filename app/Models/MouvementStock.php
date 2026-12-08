<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Journal des mouvements de stock
 */
class MouvementStock extends Model
{
    public const UPDATED_AT = null;

    public const ENTREE = 'entree';
    public const SORTIE = 'sortie';
    public const RETOUR = 'retour';
    public const AJUSTEMENT = 'ajustement';
    public const ANNULATION_ENTREE = 'annulation_entree';

    public const TYPES = [
        self::ENTREE => 'Entrée',
        self::SORTIE => 'Sortie',
        self::RETOUR => 'Retour (annulation de sortie)',
        self::AJUSTEMENT => 'Ajustement',
        self::ANNULATION_ENTREE => "Annulation d'entrée",
    ];

    protected $table = 'mouvements_stock';

    protected $fillable = ['produit_id', 'type', 'quantite', 'cout_unitaire', 'valeur', 'solde_apres',
        'cump_avant', 'cump_apres', 'source_type', 'source_id', 'user_id', 'motif'];

    protected function casts(): array
    {
        return [
            'quantite' => 'integer',
            'solde_apres' => 'integer',
            'cout_unitaire' => 'float',
            'valeur' => 'float',
            'cump_avant' => 'float',
            'cump_apres' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Le journal des mouvements de stock est immuable.'));
        static::deleting(fn () => throw new LogicException('Le journal des mouvements de stock est immuable.'));
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class);
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}