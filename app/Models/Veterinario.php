<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Veterinario extends Model
{
    protected $table = 'veterinario';

    protected $primaryKey = 'id_veterinario';

    public $timestamps = false;

    /**
     * Días de la semana (mismo número que usa Carbon con dayOfWeekIso).
     */
    public const DIAS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    protected $fillable = [
        'nombre',
        'apellidos',
        'especialidad',
        'telefono',
        'dias_trabajo',
        'hora_entrada',
        'hora_salida',
    ];

    public function citas()
    {
        return $this->hasMany(Cita::class, 'veterinario_asignado', 'id_veterinario');
    }

    public function horarios()
    {
        return $this->hasMany(Horario::class, 'id_veterinario', 'id_veterinario');
    }

    /**
     * Revisa si el doctor atiende en esa fecha (tiene ese día y un horario capturado).
     * Recibe el registro tal como lo regresa DB::table('veterinario').
     */
    public static function trabajaEl(object $veterinario, Carbon $fecha): bool
    {
        if (empty($veterinario->dias_trabajo) || empty($veterinario->hora_entrada) || empty($veterinario->hora_salida)) {
            return false;
        }

        $dias = explode(',', $veterinario->dias_trabajo);

        return in_array((string) $fecha->dayOfWeekIso, $dias, true);
    }

    /**
     * Arma las horas del día del doctor (cada Cita::MINUTOS_POR_CITA minutos) y marca cuáles están libres.
     * Una hora no está libre si ya tiene una cita (que no esté cancelada) o si ya pasó.
     *
     * @return array<int, array{hora: string, libre: bool, motivo: string|null}>
     */
    public static function horasDelDia(object $veterinario, Carbon $fecha): array
    {
        if (! self::trabajaEl($veterinario, $fecha)) {
            return [];
        }

        $ocupadas = DB::table('citas')
            ->where('veterinario_asignado', $veterinario->id_veterinario)
            ->whereDate('fecha_hora', $fecha->toDateString())
            ->where('estado', '!=', 'cancelada')
            ->pluck('fecha_hora')
            ->map(fn ($fechaHora) => Carbon::parse($fechaHora)->format('H:i'))
            ->all();

        $ahora = Carbon::now();
        $hora = Carbon::parse($fecha->toDateString().' '.$veterinario->hora_entrada);
        $salida = Carbon::parse($fecha->toDateString().' '.$veterinario->hora_salida);

        $horas = [];
        while ($hora->copy()->addMinutes(Cita::MINUTOS_POR_CITA)->lte($salida)) {
            $texto = $hora->format('H:i');
            $motivo = null;

            if (in_array($texto, $ocupadas, true)) {
                $motivo = 'Ocupada';
            } elseif ($hora->lte($ahora)) {
                $motivo = 'Ya pasó';
            }

            $horas[] = ['hora' => $texto, 'libre' => $motivo === null, 'motivo' => $motivo];
            $hora->addMinutes(Cita::MINUTOS_POR_CITA);
        }

        return $horas;
    }
}
