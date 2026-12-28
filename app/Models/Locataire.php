<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Locataire extends Model
{
    protected $fillable = ['nom', 'prenom', 'poste', 'organisme', 'telephone', 'adresse'];

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    public function getNomCompletAttribute(): string
    {
        return trim($this->prenom . ' ' . $this->nom);
    }

    public function getLibelleAttribute(): string
    {
        return $this->nom_complet . ' — ' . $this->organisme;
    }
}
