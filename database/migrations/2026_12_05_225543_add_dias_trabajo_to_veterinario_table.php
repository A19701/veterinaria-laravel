<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega los días y el horario en que atiende cada doctor.
     * dias_trabajo guarda los números de los días separados por coma (1 = lunes ... 7 = domingo), ej. "1,3,5".
     * Si se quedan vacíos, ese registro no sale como doctor del día ni se puede agendar con él.
     */
    public function up(): void
    {
        Schema::table('veterinario', function (Blueprint $table) {
            $table->string('dias_trabajo', 20)->nullable();
            $table->time('hora_entrada')->nullable();
            $table->time('hora_salida')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('veterinario', function (Blueprint $table) {
            $table->dropColumn(['dias_trabajo', 'hora_entrada', 'hora_salida']);
        });
    }
};
