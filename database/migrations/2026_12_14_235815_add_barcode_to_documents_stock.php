<?php

use App\Support\CodeBarre;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['bons_entree', 'bons_sortie', 'demandes'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->string('barcode_value', 36)->nullable()->unique();
                $t->timestamp('barcode_generated_at')->nullable();
            });
        }

        foreach (self::TABLES as $table) {
            $requete = DB::table($table)->whereNull('barcode_value');

            if ($table === 'bons_entree') {
                $requete->whereNotNull('numero');
            }

            $requete->orderBy('id')->chunkById(200, function ($lignes) use ($table) {
                foreach ($lignes as $ligne) {
                    DB::table($table)->where('id', $ligne->id)->update(CodeBarre::nouveau());
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropUnique(['barcode_value']);
                $t->dropColumn(['barcode_value', 'barcode_generated_at']);
            });
        }
    }
};