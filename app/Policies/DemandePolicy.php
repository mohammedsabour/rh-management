<?php

namespace App\Policies;

use App\Models\Demande;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Droits des demandes. Livrer / clôturer / annuler : réservés à ceux qui peuvent en créer (magasinier, admin).
 * Une demande n'est modifiable ou annulable que tant qu'aucune livraison n'a eu lieu.
 */
class DemandePolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Demande');
    }

    public function view(AuthUser $authUser, Demande $record): bool
    {
        return $authUser->can('View:Demande');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Demande');
    }

    public function update(AuthUser $authUser, Demande $record): bool
    {
        return $authUser->can('Update:Demande')
            && $record->statut === 'non_delivree'
            && ! $record->bonsSortie()->exists();
    }

    public function delete(AuthUser $authUser, Demande $record): bool
    {
        return false;   // on annule, on ne supprime pas
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function livrer(AuthUser $authUser, Demande $record): bool
    {
        return $authUser->can('Create:Demande');
    }

    public function cloturer(AuthUser $authUser, Demande $record): bool
    {
        return $authUser->can('Create:Demande');
    }

    public function annuler(AuthUser $authUser, Demande $record): bool
    {
        return $authUser->can('Create:Demande');
    }

    public function annulerBon(AuthUser $authUser, Demande $record): bool
    {
        return $authUser->can('Create:Demande');
    }
}
