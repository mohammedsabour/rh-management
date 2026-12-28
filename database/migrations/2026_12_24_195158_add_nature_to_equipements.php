<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    /**
     * Run the migrations.
     */
     public function up(): void
    {
        Schema::table('equipements', function (Blueprint $table) {
            $table->string('nature', 20)->default('publique')->index()->after('categorie_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE equipements ADD CONSTRAINT equipements_nature_check CHECK (nature IN ('publique','location'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE equipements DROP CONSTRAINT IF EXISTS equipements_nature_check');
        }
        Schema::table('equipements', fn (Blueprint $table) => $table->dropColumn('nature'));
    }
};
