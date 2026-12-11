<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permisos del mantenimiento de desparasitantes. Solo administrador los
 * tiene (igual que vacunas): los doctores usan la lista al atender, pero
 * no la administran.
 */
return new class extends Migration
{
    private const PERMISOS = ['crear-desparasitantes', 'editar-desparasitantes', 'eliminar-desparasitantes', 'leer-desparasitantes'];

    public function up(): void
    {
        $ahora = now();

        foreach (self::PERMISOS as $nombre) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $nombre,
                'guard_name' => 'web',
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }

        $rolAdministrador = DB::table('roles')->where('name', 'administrador')->value('id');
        $idsPermisos = DB::table('permissions')->whereIn('name', self::PERMISOS)->pluck('id');

        foreach ($idsPermisos as $permisoId) {
            DB::table('permission_role')->insertOrIgnore([
                'role_id' => $rolAdministrador,
                'permission_id' => $permisoId,
            ]);
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('name', self::PERMISOS)->pluck('id');

        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('name', self::PERMISOS)->delete();
    }
};
