<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class Cita extends Model
{
    protected $table = 'citas';

    protected $primaryKey = 'id_cita';

    public $timestamps = false;

    /**
     * Cada cuántos minutos se puede agendar (una cita por doctor en cada espacio).
     */
    public const MINUTOS_POR_CITA = 30;

    /**
     * Estados de una cita: valor que se guarda => texto que se muestra.
     */
    public const ESTADOS = [
        'programada' => 'En espera',
        'en_proceso' => 'En proceso',
        'atendida' => 'Terminada',
        'cancelada' => 'Cancelada',
    ];

    protected $fillable = [
        'fecha_hora',
        'veterinario_asignado',
        'paciente',
        'servicio',
        'estado',
    ];

    /**
     * Citas con los datos de la mascota, su cliente (dueño), el servicio y el doctor, listas para mostrarse.
     */
    public static function consultaDetallada(): Builder
    {
        return DB::table('citas')
            ->join('mascota_paciente', 'citas.paciente', '=', 'mascota_paciente.id_mascota')
            ->join('servicio', 'citas.servicio', '=', 'servicio.id_servicio')
            ->join('veterinario', 'citas.veterinario_asignado', '=', 'veterinario.id_veterinario')
            ->leftJoin('cliente', 'cliente.id_cliente', '=', 'mascota_paciente.id_cliente')
            ->select(
                'citas.id_cita',
                'citas.fecha_hora',
                'citas.estado',
                'citas.veterinario_asignado',
                'mascota_paciente.id_mascota',
                'mascota_paciente.nombre as mascota_nombre',
                'mascota_paciente.especie',
                'mascota_paciente.raza',
                'cliente.id_cliente',
                'cliente.nombre as dueno_nombre',
                'cliente.apellidos as dueno_apellidos',
                'cliente.telefono as dueno_telefono',
                'servicio.nombre_servicio',
                'veterinario.nombre as vet_nombre',
                'veterinario.apellidos as vet_apellidos'
            );
    }

    /**
     * Mensaje de recordatorio que se manda por WhatsApp al dueño.
     */
    public static function mensajeRecordatorio(object $cita): string
    {
        $fecha = Carbon::parse($cita->fecha_hora);
        $cuando = $fecha->isToday() ? 'hoy' : ($fecha->isTomorrow() ? 'mañana' : 'el '.$fecha->translatedFormat('l j \d\e F'));
        $saludo = $cita->dueno_nombre ? 'Hola '.$cita->dueno_nombre.', ' : 'Hola, ';

        return $saludo.'le recordamos la cita de '.$cita->mascota_nombre.' en Healthy Pets '.$cuando
            .' a las '.$fecha->format('H:i').' ('.$cita->nombre_servicio.') con Dr(a). '
            .$cita->vet_nombre.' '.$cita->vet_apellidos.'.'
            .(! empty($cita->id_cliente) ? ' Su ID de cliente es '.Cliente::folio((int) $cita->id_cliente).'.' : '')
            .' ¡Los esperamos!';
    }

    public function veterinario()
    {
        return $this->belongsTo(Veterinario::class, 'veterinario_asignado', 'id_veterinario');
    }

    public function mascota()
    {
        return $this->belongsTo(MascotaPaciente::class, 'paciente', 'id_mascota');
    }

    public function servicioInfo()
    {
        return $this->belongsTo(Servicio::class, 'servicio', 'id_servicio');
    }

    public function horarios()
    {
        return $this->hasMany(Horario::class, 'id_cita', 'id_cita');
    }
}
