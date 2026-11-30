<?php

namespace App\Policies;

use App\Models\Reforme;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Droits des dossiers de réfome.
 */
class ReformePolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Reforme');
    }

    public function view(AuthUser $authUser, Reforme $reforme): bool
    {
        return $authUser->can('View:Reforme') && ! $reforme->aPourMembre($authUser->id);
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Reforme');
    }

    public function update(AuthUser $authUser, Reforme $reforme): bool
    {
        return false;
    }

    public function delete(AuthUser $authUser, Reforme $reforme): bool
    {
        return $authUser->can('Delete:Reforme')
            && $reforme->statut === 'en_cours'
            && ! $reforme->lignes()->whereNotNull('decision')->exists()
            && ! $reforme->aPourMembre($authUser->id);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function cloturer(AuthUser $authUser, Reforme $reforme): bool
    {
        return $reforme->cree_par === $authUser->id && ! $reforme->aPourMembre($authUser->id);
    }
}