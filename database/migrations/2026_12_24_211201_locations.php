<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            
        $table->id();
            $table->string('numero', 20)->nullable()->unique();     
            $table->foreignId('locataire_id')->constrained('locataires')->restrictOnDelete();
            $table->string('objet')->nullable();                     
            $table->date('date_debut');                              
            $table->date('date_fin_prevue');
            $table->date('date_retour')->nullable();                
            $table->string('statut', 20)->default('brouillon')->index();
            $table->json('locataire_snapshot')->nullable();          
            $table->text('observations')->nullable();
            $table->text('motif_annulation')->nullable();

            $table->string('barcode_value', 36)->nullable()->unique();
            $table->timestamp('barcode_generated_at')->nullable();

            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('remis_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('remise_le')->nullable();
            $table->foreignId('retour_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('retour_enregistre_le')->nullable();
            $table->foreignId('annule_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['statut', 'date_fin_prevue']);
        });

        Schema::create('location_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $table->foreignId('equipement_id')->constrained('equipements')->restrictOnDelete();

            $table->string('mode_tarif', 10);                         
            $table->decimal('tarif', 12, 2);                          
            $table->decimal('montant_prevu', 12, 2)->nullable();      
            $table->decimal('montant_final', 12, 2)->nullable();      
            $table->decimal('indemnite', 12, 2)->default(0);          

            $table->string('etat_sortie', 20)->nullable();            
            $table->string('etat_retour', 20)->nullable();            
            $table->text('observation_retour')->nullable();
            $table->timestamps();

            $table->unique(['location_id', 'equipement_id']);
            $table->index('equipement_id');
        });

        Schema::create('paiements_location', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->unique();                   
            $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();
            $table->decimal('montant', 12, 2);
            $table->date('date_paiement');
            $table->string('mode', 20);                               
            $table->string('reference', 100)->nullable();             
            $table->text('observations')->nullable();
            $table->foreignId('recu_par')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('annule_le')->nullable();
            $table->foreignId('annule_par')->nullable()->constrained('users')->nullOnDelete();
            $table->text('motif_annulation')->nullable();
            $table->timestamps();

            $table->index(['location_id', 'annule_le']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE locations ADD CONSTRAINT locations_statut_check CHECK (statut IN ('brouillon','en_cours','terminee','annulee'))");
            DB::statement('ALTER TABLE locations ADD CONSTRAINT locations_dates_check CHECK (date_fin_prevue >= date_debut)');
            DB::statement("ALTER TABLE location_lignes ADD CONSTRAINT location_lignes_mode_check CHECK (mode_tarif IN ('forfait','jour'))");
            DB::statement('ALTER TABLE location_lignes ADD CONSTRAINT location_lignes_montants_check CHECK (tarif >= 0 AND indemnite >= 0)');
            DB::statement('ALTER TABLE paiements_location ADD CONSTRAINT paiements_location_montant_check CHECK (montant > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements_location');
        Schema::dropIfExists('location_lignes');
        Schema::dropIfExists('locations');
    }
};