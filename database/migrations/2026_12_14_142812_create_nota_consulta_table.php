<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Notas del doctor en el expediente de cada mascota (diagnóstico y tratamiento de cada consulta).
     */
    public function up(): void
    {
        Schema::create('nota_consulta', function (Blueprint $table) {
            $table->id('id_nota');
            $table->foreignId('id_mascota')
                ->constrained('mascota_paciente', 'id_mascota')
                ->cascadeOnDelete();
            $table->foreignId('id_veterinario')->nullable()
                ->constrained('veterinario', 'id_veterinario')
                ->nullOnDelete();
            $table->date('fecha');
            $table->decimal('peso', 8, 2)->nullable();
            $table->text('diagnostico');
            $table->text('tratamiento')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nota_consulta');
    }
};
