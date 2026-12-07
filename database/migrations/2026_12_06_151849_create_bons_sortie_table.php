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
        Schema::create('bons_sortie', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();            
            $table->foreignId('demande_id')->constrained('demandes')->restrictOnDelete();
            $table->date('date_sortie');
            $table->string('statut', 20)->default('valide');
            $table->foreignId('livre_par')->constrained('users')->restrictOnDelete();
            $table->foreignId('annule_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('annule_le')->nullable();
            $table->timestamps();

            $table->index('statut');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bons_sortie');
    }
};