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
        Schema::create('mouvements_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produit_id')->constrained('produits')->restrictOnDelete();
            $table->string('type', 30);
            $table->integer('quantite');                          
            $table->decimal('cout_unitaire', 14, 4);
            $table->decimal('valeur', 16, 2);                        
            $table->integer('solde_apres');
            $table->decimal('cump_avant', 14, 4);
            $table->decimal('cump_apres', 14, 4);
            $table->nullableMorphs('source');              
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('motif')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['produit_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mouvement_stocks');
    }
};
