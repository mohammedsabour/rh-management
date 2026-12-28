<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locataires', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('prenom');
            $table->string('poste')->nullable();            
            $table->string('organisme');                   
            $table->string('telephone', 30)->nullable();
            $table->string('adresse')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['nom', 'prenom']);
            $table->index('organisme');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locataires');
    }
};