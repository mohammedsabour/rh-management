<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReformeEquipement extends Model
{
    protected $table = 'reforme_equipements';

    public const DECISIONS = [
        'reforme' => 'Réformé',
        'refuse' => 'Réforme refusée',
    ];

    protected $fillable = ['reforme_id', 'equipement_id', 'decision', 'remarque', 'decide_par', 'decide_le',
        'expertise_document', 'expertise_expert', 'expertise_date'];

    protected function casts(): array
    {
        return ['decide_le' => 'datetime', 'expertise_date' => 'date'];
    }

    public function reforme(): BelongsTo
    {
        return $this->belongsTo(Reforme::class);
    }

    public function equipement(): BelongsTo
    {
        return $this->belongsTo(Equipement::class);
    }

    public function decideur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decide_par');
    }

    public function decider(string $decision, ?string $remarque, int $userId): void
    {
        DB::transaction(function () use ($decision, $remarque, $userId) {
            $ligne = self::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($ligne->decision !== null || $ligne->reforme->statut !== 'en_cours') {
                throw new RuntimeException('Cet équipement a déjà fait l\'objet d\'une décision.');
            }

            if (! $ligne->reforme->estPresident($userId)) {
                throw new RuntimeException('Seul le président de la commission peut décider.');
            }

            if ($decision === 'reforme') {
                $equipement = Equipement::whereKey($ligne->equipement_id)->lockForUpdate()->firstOrFail();

                if ($equipement->etat !== 'hors_service' || ! in_array($equipement->statut, ['en_stock', 'en_maintenance'], true)) {
                    throw new RuntimeException('Seul un équipement « Hors service », en stock ou en maintenance, peut être réformé.');
                }

                if (blank($ligne->expertise_document)) {
                    throw new RuntimeException('Le document d\'expertise de l\'équipement est manquant.');
                }

                $equipement->update(['statut' => 'reforme']);
            }

            $ligne->update([
                'decision' => $decision,
                'remarque' => $remarque,
                'decide_par' => $userId,
                'decide_le' => now(),
            ]);
        });

        $this->refresh();
    }
}