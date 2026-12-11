<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo de desparasitantes. Antes era una lista fija en el código de
     * "Atender consulta"; se vuelve editable desde Mantenimiento (igual que
     * las vacunas) y se siembra con los mismos valores que ya existían.
     */
    public function up(): void
    {
        Schema::create('tipos_desparasitante', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 191)->unique();
            $table->timestamps();
        });

        $nombres = [
            'ALCOBEST 25%', 'ALBEX TABLETAS', 'IVERMECTINA 1%', 'ALBENDAZOL POTENCIADO',
            'PIRANTEL + PRAZIQUANTEL', 'CESTODAN', 'CANICUR', 'FEBENDAZOL',
        ];

        $ahora = now();

        DB::table('tipos_desparasitante')->insert(
            array_map(fn (string $nombre) => ['nombre' => $nombre, 'created_at' => $ahora, 'updated_at' => $ahora], $nombres)
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_desparasitante');
    }
};
