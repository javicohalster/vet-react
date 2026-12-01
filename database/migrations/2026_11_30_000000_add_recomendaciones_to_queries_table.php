<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agrega "Recomendaciones" a la consulta general: se captura junto al
 * tratamiento y se imprime al final de la receta, después de medicamentos
 * e indicaciones.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('queries', function (Blueprint $table) {
            $table->text('recomendaciones')->nullable()->after('trata');
        });
    }

    public function down(): void
    {
        Schema::table('queries', function (Blueprint $table) {
            $table->dropColumn('recomendaciones');
        });
    }
};
