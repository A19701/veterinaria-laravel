<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DuenoMascota extends Model
{
    protected $table = 'dueno_mascota';

    protected $primaryKey = 'id_dueno';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'apellidos',
        'telefono',
        'id_mascota',
    ];

    /**
     * Arma el enlace de WhatsApp con el mensaje ya escrito.
     * Un número de 10 dígitos se toma como de México (se le pone el 52 adelante).
     * Regresa null si no hay teléfono o no parece un número válido.
     */
    public static function enlaceWhatsApp(?string $telefono, string $mensaje): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $telefono);

        if (strlen($digitos) === 10) {
            $digitos = '52'.$digitos;
        }

        if (strlen($digitos) < 11 || strlen($digitos) > 15) {
            return null;
        }

        return 'https://wa.me/'.$digitos.'?text='.rawurlencode($mensaje);
    }

    public function mascota()
    {
        return $this->belongsTo(MascotaPaciente::class, 'id_mascota', 'id_mascota');
    }
}
