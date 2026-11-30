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
        Schema::create('reforme_equipements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reforme_id')->constrained('reformes')->cascadeOnDelete();
            $table->foreignId('equipement_id')->constrained('equipements')->cascadeOnDelete();
            $table->string('expertise_document')->nullable();     
            $table->string('expertise_expert')->nullable();
            $table->date('expertise_date')->nullable();
            $table->string('decision', 20)->nullable();
            $table->text('remarque')->nullable();
            $table->foreignId('decide_par')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decide_le')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reforme_equipements');
    }
};
