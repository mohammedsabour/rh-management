<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('produits', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('designation');
            $table->foreignId('categorie_produit_id')->constrained('categories_produits')->restrictOnDelete();
            $table->string('unite', 30);
            $table->unsignedInteger('seuil_alerte')->default(0);
            $table->unsignedInteger('stock_actuel')->default(0);
            $table->decimal('cump', 14, 4)->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE produits ADD CONSTRAINT produits_stock_positif CHECK (stock_actuel >= 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('produits');
    }
};
