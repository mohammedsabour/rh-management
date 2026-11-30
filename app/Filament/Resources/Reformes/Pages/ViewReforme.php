<?php

namespace App\Filament\Resources\Reformes\Pages;

use App\Filament\Resources\Reformes\ReformeResource;
use App\Models\Reforme;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class ViewReforme extends ViewRecord
{
    protected static string $resource = ReformeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pv')
                ->label(fn (Reforme $record) => $record->est_termine ? 'PV de réforme' : 'Aperçu du PV')
                ->icon(Heroicon::OutlinedPrinter)
                ->color(fn (Reforme $record) => $record->est_termine ? 'info' : 'gray')
                ->url(fn (Reforme $record) => route('reformes.pv', $record))
                ->openUrlInNewTab(),

            Action::make('cloturer')
                ->label('Clôturer le dossier')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('danger')
                ->visible(fn (Reforme $record) => ! $record->est_termine && Gate::allows('cloturer', $record))
                ->requiresConfirmation()
                ->modalHeading('Clôturer le dossier de réforme ?')
                ->modalDescription('Tous les équipements doivent avoir une décision. Après la clôture, plus aucune décision ni aucun ajout n\'est possible et le PV de réforme devient officiel.')
                ->modalSubmitActionLabel('Oui, clôturer')
                ->action(function (Reforme $record) {
                    abort_unless(Gate::allows('cloturer', $record), 403);

                    try {
                        $record->cloturer();
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title('Dossier clôturé')->send();
                    $this->refreshFormData(['statut', 'termine_le']);
                }),
        ];
    }
}