<?php

namespace App\Policies;

use App\Models\BonEntree;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Droits des bons d'entrée. Valider / annuler : réservés à ceux qui peuvent en créer (magasinier, admin).
 * Un bon n'est modifiable ou supprimable qu'en brouillon.
 */
class BonEntreePolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:BonEntree');
    }

    public function view(AuthUser $authUser, BonEntree $record): bool
    {
        return $authUser->can('View:BonEntree');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:BonEntree');
    }

    public function update(AuthUser $authUser, BonEntree $record): bool
    {
        return $authUser->can('Update:BonEntree') && $record->statut === 'brouillon';
    }

    public function delete(AuthUser $authUser, BonEntree $record): bool
    {
        return $authUser->can('Delete:BonEntree') && $record->statut === 'brouillon';
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function valider(AuthUser $authUser, BonEntree $record): bool
    {
        return $authUser->can('Create:BonEntree');
    }

    public function annuler(AuthUser $authUser, BonEntree $record): bool
    {
        return $authUser->can('Create:BonEntree');
    }
}
