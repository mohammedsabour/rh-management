<?php

namespace App\Filament\Resources\Demandes\Schemas;

use App\Models\Demande;
use App\Filament\Resources\Demandes\DemandeResource;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DemandeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->columnSpanFull()->schema([
                TextEntry::make('numero')->label('N°'),
                TextEntry::make('beneficiaire')->label('Bénéficiaire')
                    ->state(fn (Demande $r) => DemandeResource::nomUtilisateur($r->beneficiaire)),
                TextEntry::make('statut')->label('Statut')->badge()
                    ->formatStateUsing(fn ($state) => Demande::STATUTS[$state] ?? $state)
                    ->color(fn ($state) => DemandeResource::couleurStatut($state)),
                TextEntry::make('date_demande')->label('Date')->date('d/m/Y'),
                TextEntry::make('createur')->label('Saisie par')
                    ->state(fn (Demande $r) => DemandeResource::nomUtilisateur($r->createur)),
                TextEntry::make('cloturee_le')->label('Clôturée le')->dateTime('d/m/Y H:i')->placeholder('—'),
                TextEntry::make('observations')->label('Observations')->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }
}