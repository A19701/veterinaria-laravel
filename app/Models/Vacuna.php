<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vacuna extends Model
{
    protected $table = 'vacuna';

    protected $primaryKey = 'id_vacuna';

    public $timestamps = false;

    /**
     * Días antes de la siguiente dosis en que ya se avisa que "le toca pronto".
     */
    public const DIAS_DE_AVISO = 30;

    protected $fillable = [
        'id_mascota',
        'nombre',
        'fecha_aplicacion',
        'proxima_dosis',
    ];

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(MascotaPaciente::class, 'id_mascota', 'id_mascota');
    }

    /**
     * Cómo va la siguiente dosis: vencida, pronto (dentro de DIAS_DE_AVISO), al_dia o sin_fecha.
     */
    public static function estadoDosis(?string $proximaDosis): string
    {
        if (! $proximaDosis) {
            return 'sin_fecha';
        }

        $fecha = Carbon::parse($proximaDosis)->startOfDay();

        if ($fecha->lt(Carbon::today())) {
            return 'vencida';
        }

        if ($fecha->lte(Carbon::today()->addDays(self::DIAS_DE_AVISO))) {
            return 'pronto';
        }

        return 'al_dia';
    }
}
