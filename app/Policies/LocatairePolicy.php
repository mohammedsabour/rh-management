<?php

namespace App\Policies;

use App\Models\Locataire;
use Illuminate\Foundation\Auth\User as AuthUser;

class LocatairePolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Locataire');
    }

    public function view(AuthUser $authUser, Locataire $record): bool
    {
        return $authUser->can('View:Locataire');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Locataire');
    }

    public function update(AuthUser $authUser, Locataire $record): bool
    {
        return $authUser->can('Update:Locataire');
    }

    public function delete(AuthUser $authUser, Locataire $record): bool
    {
        return $authUser->can('Delete:Locataire') && ! $record->locations()->exists();
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }
}