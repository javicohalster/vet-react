<?php

namespace App\Console\Commands;

use App\Mail\RecordatorioCita;
use App\Models\ConsultaVacuna;
use App\Models\Query;
use App\Models\Unity;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Avisa por correo a los propietarios cuyo paciente tiene, para mañana, una
 * próxima cita, vacuna o desparasitación programada. Reemplaza al comando
 * `recordatorio:activa` del sistema anterior.
 *
 * Las fechas de seguimiento se guardaron históricamente como texto libre en
 * dos formatos distintos (d-m-Y en registros antiguos, Y-m-d en los nuevos),
 * así que se comparan ambos.
 */
class EnviarRecordatorios extends Command
{
    protected $signature = 'recordatorios:enviar';

    protected $description = 'Envía un correo recordatorio a los pacientes con cita, vacuna o desparasitación programada para mañana';

    public function handle(): void
    {
        $fechasValidas = [
            Carbon::tomorrow()->format('Y-m-d'),
            Carbon::tomorrow()->format('d-m-Y'),
        ];

        $clinica = Unity::orderBy('id')->first();
        $fechaLegible = Carbon::tomorrow()->translatedFormat('l d \\d\\e F \\d\\e Y');

        $consultas = Query::query()
            ->whereNotNull('paciente_id')
            ->where(function ($q) use ($fechasValidas) {
                $q->whereIn('fechasiguientecita', $fechasValidas)
                    ->orWhereIn('fechavacunasiguiente', $fechasValidas)
                    ->orWhereIn('fechasigueintedesparasitacion', $fechasValidas);
            })
            ->with('paciente:id,nombres,apellidos,email')
            ->get(['id', 'paciente_id', 'fechasiguientecita', 'fechavacunasiguiente', 'fechasigueintedesparasitacion']);

        $enviados = 0;
        $fallidos = 0;

        foreach ($consultas as $consulta) {
            $paciente = $consulta->paciente;
            if (! $paciente || ! $paciente->email) {
                continue;
            }

            foreach ($this->motivos() as $columna => $motivo) {
                if (! in_array($consulta->{$columna}, $fechasValidas, true)) {
                    continue;
                }

                if ($this->enviar($paciente, $motivo, $fechaLegible, $clinica, "consulta #{$consulta->id}")) {
                    $enviados++;
                } else {
                    $fallidos++;
                }
            }
        }

        // Vacunas registradas en `consulta_vacunas` (una consulta puede tener
        // varias); esta fecha sí es una columna `date` real, sin el problema
        // de formatos mixtos de las de arriba.
        $vacunas = ConsultaVacuna::whereDate('fecha_siguiente_vacuna', Carbon::tomorrow())
            ->with('consulta.paciente:id,nombres,apellidos,email')
            ->get();

        foreach ($vacunas as $vacuna) {
            $paciente = $vacuna->consulta?->paciente;
            if (! $paciente || ! $paciente->email) {
                continue;
            }

            if ($this->enviar($paciente, 'una vacuna', $fechaLegible, $clinica, "consulta_vacuna #{$vacuna->id}")) {
                $enviados++;
            } else {
                $fallidos++;
            }
        }

        $this->info("Recordatorios enviados: {$enviados}, fallidos: {$fallidos}");
        Log::info("recordatorios:enviar terminó — enviados: {$enviados}, fallidos: {$fallidos}");
    }

    /**
     * Envía un recordatorio. Un correo malo (dirección inválida, rechazo del
     * servidor) no debe cortar el envío al resto de pacientes, así que el
     * error se registra y se sigue con el siguiente.
     */
    private function enviar(User $paciente, string $motivo, string $fecha, ?Unity $clinica, string $origen): bool
    {
        try {
            Mail::to(trim($paciente->email))->send(new RecordatorioCita(
                paciente: (string) $paciente->nombres,
                propietario: (string) $paciente->apellidos,
                motivo: $motivo,
                fecha: $fecha,
                clinica: $clinica,
            ));
        } catch (Throwable $e) {
            Log::error("Recordatorio ({$motivo}) NO enviado a {$paciente->email} — {$origen}: {$e->getMessage()}");

            return false;
        }

        Log::info("Recordatorio ({$motivo}) enviado a {$paciente->email} — {$origen}");

        return true;
    }

    /** @return array<string, string> columna de `queries` => texto del motivo para el correo */
    private function motivos(): array
    {
        return [
            'fechasiguientecita' => 'una cita',
            'fechavacunasiguiente' => 'una vacuna',
            'fechasigueintedesparasitacion' => 'una desparasitación',
        ];
    }
}
