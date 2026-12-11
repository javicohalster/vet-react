<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Ordenable;
use App\Models\Query;
use App\Models\TipoDesparasitante;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mantenimiento del catálogo de desparasitantes. Antes era una lista fija
 * en el código de "Atender consulta"; ahora se administra aquí y ese
 * formulario la consulta desde la base (igual que las vacunas).
 */
class TipoDesparasitanteController extends Controller
{
    use Ordenable;

    private const COLUMNAS_ORDENABLES = ['nombre' => 'nombre'];

    public function index(Request $request): Response
    {
        $buscar = trim((string) $request->query('buscar', ''));

        $consulta = TipoDesparasitante::query()
            ->when($buscar !== '', fn ($q) => $q->where('nombre', 'like', "%{$buscar}%"));

        $orden = $this->aplicarOrden($consulta, $request, self::COLUMNAS_ORDENABLES, 'nombre');

        $desparasitantes = $consulta
            ->paginate(15)
            ->withQueryString()
            ->through(fn (TipoDesparasitante $tipo) => [
                'id' => $tipo->id,
                'nombre' => $tipo->nombre,
                'aplicaciones' => Query::where('descripciondesparacitacion', $tipo->nombre)->count(),
            ]);

        return Inertia::render('desparasitantes/index', [
            'desparasitantes' => $desparasitantes,
            'filtros' => ['buscar' => $buscar, ...$orden],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:191', Rule::unique('tipos_desparasitante', 'nombre')],
        ], [], ['nombre' => 'nombre']);

        $tipo = TipoDesparasitante::create($datos);

        return back()->with('success', "El desparasitante {$tipo->nombre} ha sido guardado exitosamente.");
    }

    public function update(Request $request, TipoDesparasitante $desparasitante): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:191', Rule::unique('tipos_desparasitante', 'nombre')->ignore($desparasitante->id)],
        ], [], ['nombre' => 'nombre']);

        $desparasitante->update($datos);

        return back()->with('success', "El desparasitante {$desparasitante->nombre} ha sido actualizado correctamente.");
    }

    public function destroy(TipoDesparasitante $desparasitante): RedirectResponse
    {
        $nombre = $desparasitante->nombre;
        $desparasitante->delete();

        return back()->with('success', "El desparasitante {$nombre} ha sido eliminado del catálogo. Las consultas ya registradas con él no se modifican.");
    }
}
