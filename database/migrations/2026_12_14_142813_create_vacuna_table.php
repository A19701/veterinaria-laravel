<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Vacunas que se le ponen a cada mascota y cuándo le toca la siguiente dosis.
     */
    public function up(): void
    {
        Schema::create('vacuna', function (Blueprint $table) {
            $table->id('id_vacuna');
            $table->foreignId('id_mascota')
                ->constrained('mascota_paciente', 'id_mascota')
                ->cascadeOnDelete();
            $table->string('nombre', 100);
            $table->date('fecha_aplicacion');
            $table->date('proxima_dosis')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacuna');
    }
};
