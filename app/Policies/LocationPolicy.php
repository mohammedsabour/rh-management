<?php

namespace App\Policies;

use App\Models\Location;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Droits des locations. Remise, retour et annulation : réservés à ceux qui peuvent créer une location.
 * Encaissement : permission dédiée « Encaisser:Location » (comptable). Modifier / supprimer : brouillon uniquement.
 */
class LocationPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Location');
    }

    public function view(AuthUser $authUser, Location $record): bool
    {
        return $authUser->can('View:Location');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Location');
    }

    public function update(AuthUser $authUser, Location $record): bool
    {
        return $authUser->can('Update:Location') && $record->statut === 'brouillon';
    }

    public function delete(AuthUser $authUser, Location $record): bool
    {
        return $authUser->can('Delete:Location') && $record->statut === 'brouillon';
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function remettre(AuthUser $authUser, Location $record): bool
    {
        return $authUser->can('Create:Location');
    }

    public function retourner(AuthUser $authUser, Location $record): bool
    {
        return $authUser->can('Create:Location');
    }

    public function annuler(AuthUser $authUser, Location $record): bool
    {
        return $authUser->can('Create:Location');
    }

    public function encaisser(AuthUser $authUser, Location $record): bool
    {
        return $authUser->can('Encaisser:Location');
    }
}