<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemandeLigne extends Model
{
    protected $table = 'demande_lignes';

    protected $fillable = ['demande_id', 'produit_id', 'quantite_demandee'];

    protected function casts(): array
    {
        return ['quantite_demandee' => 'integer', 'quantite_livree' => 'integer'];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class);
    }

    public function getResteALivrerAttribute(): int
    {
        return max(0, $this->quantite_demandee - $this->quantite_livree);
    }
}
