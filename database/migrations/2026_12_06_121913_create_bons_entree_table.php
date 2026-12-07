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
        Schema::create('bons_entree', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->nullable()->unique();
            $table->string('type', 20)->default('reception');
            $table->date('date_entree');
            $table->string('reference_document')->nullable();
            $table->text('observations')->nullable();
            $table->string('statut', 20)->default('brouillon');
            $table->foreignId('cree_par')->constrained('users')->restrictOnDelete();
            $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('valide_le')->nullable();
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
        Schema::dropIfExists('bons_entree');
    }
};
