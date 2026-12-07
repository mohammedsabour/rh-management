<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bon_sortie_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bon_sortie_id')->constrained('bons_sortie')->cascadeOnDelete();
            $table->foreignId('demande_ligne_id')->constrained('demande_lignes')->restrictOnDelete();
            $table->foreignId('produit_id')->constrained('produits')->restrictOnDelete();
            $table->unsignedInteger('quantite');
            $table->decimal('cout_unitaire', 14, 4);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bon_sortie_lignes');
    }
};
