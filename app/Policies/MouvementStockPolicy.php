<?php

namespace App\Policies;

use App\Models\MouvementStock;
use Illuminate\Foundation\Auth\User as AuthUser;

/** Le journal est en lecture seule pour tout le monde. */
class MouvementStockPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MouvementStock');
    }

    public function view(AuthUser $authUser, MouvementStock $record): bool
    {
        return $authUser->can('View:MouvementStock');
    }

    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    public function update(AuthUser $authUser, MouvementStock $record): bool
    {
        return false;
    }

    public function delete(AuthUser $authUser, MouvementStock $record): bool
    {
        return false;
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }
}
