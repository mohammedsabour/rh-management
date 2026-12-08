<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BonSortieLigne extends Model
{
    protected $table = 'bon_sortie_lignes';

    protected $fillable = ['bon_sortie_id', 'demande_ligne_id', 'produit_id', 'quantite', 'cout_unitaire'];

    protected function casts(): array
    {
        return ['quantite' => 'integer', 'cout_unitaire' => 'float'];
    }

    public function bonSortie(): BelongsTo
    {
        return $this->belongsTo(BonSortie::class);
    }

    public function demandeLigne(): BelongsTo
    {
        return $this->belongsTo(DemandeLigne::class);
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class);
    }
}