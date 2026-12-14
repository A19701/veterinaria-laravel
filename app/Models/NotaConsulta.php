<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaConsulta extends Model
{
    protected $table = 'nota_consulta';

    protected $primaryKey = 'id_nota';

    public $timestamps = false;

    protected $fillable = [
        'id_mascota',
        'id_veterinario',
        'fecha',
        'peso',
        'diagnostico',
        'tratamiento',
    ];

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(MascotaPaciente::class, 'id_mascota', 'id_mascota');
    }

    public function veterinario(): BelongsTo
    {
        return $this->belongsTo(Veterinario::class, 'id_veterinario', 'id_veterinario');
    }
}
