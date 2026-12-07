<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class BonEntreeLigne extends Model
{
    protected $table = 'bon_entree_lignes';

    protected $fillable = ['bon_entree_id', 'produit_id', 'quantite', 'prix_unitaire'];

    protected function casts(): array
    {
        return ['quantite' => 'integer', 'prix_unitaire' => 'float'];
    }

    protected static function booted(): void
    {
        // Les lignes d'un bon validé ou annulé sont figées
        $garde = function (self $ligne) {
            if ($ligne->bonEntree()->value('statut') !== 'brouillon') {
                throw new LogicException("Les lignes d'un bon d'entrée validé ne sont plus modifiables.");
            }
        };

        static::updating($garde);
        static::deleting($garde);
        static::creating($garde);
    }

    public function bonEntree(): BelongsTo
    {
        return $this->belongsTo(BonEntree::class);
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class);
    }
}
