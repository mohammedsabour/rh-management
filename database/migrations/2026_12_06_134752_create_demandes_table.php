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
        Schema::create('demandes', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('beneficiaire_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('cree_par')->constrained('users')->restrictOnDelete();
            $table->date('date_demande');
            $table->text('observations')->nullable();
            $table->string('statut', 30)->default('non_delivree');
            $table->timestamp('cloturee_le')->nullable();
            $table->timestamps();

            $table->index('statut');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('demandes');
    }
};
