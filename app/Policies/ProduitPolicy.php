<?php

namespace App\Policies;

use App\Models\Produit;
use Illuminate\Foundation\Auth\User as AuthUser;

class ProduitPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Produit');
    }

    public function view(AuthUser $authUser, Produit $record): bool
    {
        return $authUser->can('View:Produit');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Produit');
    }

    public function update(AuthUser $authUser, Produit $record): bool
    {
        return $authUser->can('Update:Produit');
    }

    public function delete(AuthUser $authUser, Produit $record): bool
    {
        return $authUser->can('Delete:Produit')
            && ! $record->mouvements()->exists();
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function ajuster(AuthUser $authUser, Produit $record): bool
    {
        return $authUser->can('Update:Produit');
    }
}
