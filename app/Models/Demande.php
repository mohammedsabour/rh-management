<?php

namespace App\Models;

use App\Support\NumeroDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use App\Support\CodeBarre;

use RuntimeException;

class Demande extends Model
{
    public const STATUTS = [
        'non_delivree' => 'Non délivrée',
        'partiellement_livree' => 'Partiellement livrée',
        'livree' => 'Livrée',
        'cloturee' => 'Clôturée (reste abandonné)',
        'annulee' => 'Annulée',
    ];

    protected $fillable = ['numero', 'beneficiaire_id', 'cree_par', 'date_demande', 'observations', 'statut', 'cloturee_le',
        'barcode_value', 'barcode_generated_at'];

    protected function casts(): array
    {
        return ['date_demande' => 'date', 'cloturee_le' => 'datetime', 'barcode_generated_at' => 'datetime'];
    }

    public function beneficiaire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'beneficiaire_id');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(DemandeLigne::class);
    }

    public function bonsSortie(): HasMany
    {
        return $this->hasMany(BonSortie::class);
    }

    public function getPeutEtreLivreeAttribute(): bool
    {
        return in_array($this->statut, ['non_delivree', 'partiellement_livree'], true);
    }

    /**
     * Crée une demande non délivrée.
     *
     * @param  array<int
     *
     * @throws RuntimeException
     */
    public static function creer(int $beneficiaireId, array $lignes, int $userId, ?string $observations = null, ?string $date = null): self
    {
        $quantites = collect($lignes)->groupBy('produit_id')->map(fn ($g) => (int) $g->sum('quantite'));

        if ($quantites->isEmpty()) {
            throw new RuntimeException('La demande doit contenir au moins un produit.');
        }
        if ($quantites->contains(fn (int $q) => $q <= 0)) {
            throw new RuntimeException('Chaque quantité demandée doit être strictement positive.');
        }

        return DB::transaction(function () use ($beneficiaireId, $quantites, $userId, $observations, $date) {
            $actifs = Produit::whereIn('id', $quantites->keys())->where('actif', true)->count();

            if ($actifs !== $quantites->count()) {
                throw new RuntimeException('Un des produits est introuvable ou désactivé.');
            }

            $demande = self::create([
                'numero' => NumeroDocument::suivant('DM', 'demandes'),
                'beneficiaire_id' => $beneficiaireId,
                'cree_par' => $userId,
                'date_demande' => $date ?? now()->toDateString(),
                'observations' => $observations,
                'statut' => 'non_delivree',
            ] + CodeBarre::nouveau());

            foreach ($quantites as $produitId => $quantite) {
                $demande->lignes()->create(['produit_id' => $produitId, 'quantite_demandee' => $quantite]);
            }

            return $demande;
        });
    }

    /**
     * Modifie une demande qui n'a encore fait l'objet d'aucune livraison (ni bon, même annulé).
     *
     * @param  array<string, mixed>  $donnees  beneficiaire_id, date_demande, observations
     * @param  array<int, array{produit_id: int, quantite: int}>  $lignes
     *
     * @throws RuntimeException
     */
    public function modifier(array $donnees, array $lignes): void
    {
        $quantites = collect($lignes)->groupBy('produit_id')->map(fn ($g) => (int) $g->sum('quantite'));

        if ($quantites->isEmpty() || $quantites->contains(fn (int $q) => $q <= 0)) {
            throw new RuntimeException('La demande doit contenir au moins un produit, avec des quantités strictement positives.');
        }

        DB::transaction(function () use ($donnees, $quantites) {
            $demande = self::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($demande->statut !== 'non_delivree' || $demande->bonsSortie()->exists()) {
                throw new RuntimeException("Une demande qui a déjà donné lieu à une livraison n'est plus modifiable.");
            }

            if (Produit::whereIn('id', $quantites->keys())->where('actif', true)->count() !== $quantites->count()) {
                throw new RuntimeException('Un des produits est introuvable ou désactivé.');
            }

            $demande->update(collect($donnees)->only(['beneficiaire_id', 'date_demande', 'observations'])->all());

            $demande->lignes()->delete();

            foreach ($quantites as $produitId => $quantite) {
                $demande->lignes()->create(['produit_id' => $produitId, 'quantite_demandee' => $quantite]);
            }
        });

        $this->refresh();
    }

    /**
     * Livraison (totale ou partielle)
     *
     * @param  array<int, int>  $quantites
     *
     * @throws RuntimeException
     */
    public function livrer(array $quantites, int $userId, ?string $date = null): BonSortie
    {
        $bon = DB::transaction(function () use ($quantites, $userId, $date) {
            $demande = self::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if (! $demande->peut_etre_livree) {
                throw new RuntimeException('Cette demande ne peut plus être livrée (statut : ' . self::STATUTS[$demande->statut] . ').');
            }

            $lignes = $demande->lignes()->lockForUpdate()->get()->keyBy('id');

            $aLivrer = collect($quantites)->map(fn ($q) => (int) $q)->filter(fn (int $q) => $q > 0);

            if ($aLivrer->isEmpty()) {
                throw new RuntimeException('Aucune quantité à livrer.');
            }

            foreach ($aLivrer as $ligneId => $quantite) {
                $ligne = $lignes->get($ligneId) ?? throw new RuntimeException("Une ligne n'appartient pas à cette demande.");

                if ($quantite > $ligne->reste_a_livrer) {
                    throw new RuntimeException("Quantité supérieure au reste à livrer ({$ligne->reste_a_livrer}) pour « {$ligne->produit->designation} ».");
                }
            }

            $produits = Produit::verrouiller($aLivrer->keys()->map(fn ($id) => $lignes[$id]->produit_id));

            $bon = BonSortie::create([
                'numero' => NumeroDocument::suivant('BS', 'bons_sortie'),
                'demande_id' => $demande->id,
                'date_sortie' => $date ?? now()->toDateString(),
                'statut' => 'valide',
                'livre_par' => $userId,
            ] + CodeBarre::nouveau());

            foreach ($aLivrer as $ligneId => $quantite) {
                $ligne = $lignes[$ligneId];
                $produit = $produits[$ligne->produit_id];

                $ligneBon = $bon->lignes()->create([
                    'demande_ligne_id' => $ligne->id,
                    'produit_id' => $produit->id,
                    'quantite' => $quantite,
                    'cout_unitaire' => $produit->cump,        // CUMP figé
                ]);

                $produit->sortir($quantite, $ligneBon, $userId, "Bon de sortie {$bon->numero} — demande {$demande->numero}");

                $ligne->increment('quantite_livree', $quantite);
            }

            $demande->recalculerStatut();

            return $bon;
        });

        $this->refresh();

        return $bon;
    }

    public function cloturer(): void
    {
        DB::transaction(function () {
            $demande = self::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($demande->statut !== 'partiellement_livree') {
                throw new RuntimeException('Seule une demande partiellement livrée peut être clôturée.');
            }

            $demande->update(['statut' => 'cloturee', 'cloturee_le' => now()]);
        });

        $this->refresh();
    }

    public function annuler(): void
    {
        DB::transaction(function () {
            $demande = self::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($demande->statut !== 'non_delivree' || $demande->bonsSortie()->where('statut', 'valide')->exists()) {
                throw new RuntimeException("Seule une demande sans aucune livraison peut être annulée. Annulez d'abord ses bons de sortie.");
            }

            $demande->update(['statut' => 'annulee']);
        });

        $this->refresh();
    }

    public function recalculerStatut(): void
    {
        if (in_array($this->statut, ['cloturee', 'annulee'], true)) {
            return;
        }

        $lignes = $this->lignes()->get();

        $statut = match (true) {
            (int) $lignes->sum('quantite_livree') === 0 => 'non_delivree',
            $lignes->every(fn (DemandeLigne $l) => $l->quantite_livree >= $l->quantite_demandee) => 'livree',
            default => 'partiellement_livree',
        };

        if ($statut !== $this->statut) {
            $this->update(['statut' => $statut]);
        }
    }
}
