<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catálogo de desparasitantes disponibles al atender una consulta (Mantenimiento > Desparasitantes). */
class TipoDesparasitante extends Model
{
    protected $table = 'tipos_desparasitante';

    protected $fillable = ['nombre'];
}
