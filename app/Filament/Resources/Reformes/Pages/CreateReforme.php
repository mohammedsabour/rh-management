<?php

namespace App\Filament\Resources\Reformes\Pages;

use App\Filament\Resources\Reformes\ReformeResource;
use App\Models\Reforme;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateReforme extends CreateRecord
{
    protected static string $resource = ReformeResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        $president = Arr::pull($data, 'president');
        $membres = Arr::pull($data, 'membres') ?? [];

        $tous = collect([$president, ...$membres])->filter();

        $interdit = $tous->contains(Auth::id())
            || User::whereIn('id', $tous)->whereHas('roles', fn ($q) => $q->where('name', 'admin'))->exists();

        if ($tous->count() !== 3 || $tous->unique()->count() !== 3 || $interdit) {
            Notification::make()->danger()->title('Composition invalide')
                ->body('Un président et deux membres différents ; ni le créateur du dossier ni un administrateur ne peuvent en faire partie.')
                ->send();

            $this->halt();
        }

        return DB::transaction(function () use ($data, $president, $membres) {
            $reforme = Reforme::create($data + ['statut' => 'en_cours', 'cree_par' => Auth::id()]);

            $reforme->membres()->create(['user_id' => $president, 'role' => 'president']);
            foreach ($membres as $membre) {
                $reforme->membres()->create(['user_id' => $membre, 'role' => 'membre']);
            }

            return $reforme;
        });
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}