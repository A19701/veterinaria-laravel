<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DoctoresSeeder extends Seeder
{
    /**
     * Agrega los doctores de ejemplo a la tabla veterinario, con los días y horario en que atienden.
     * Si ya existen (mismo nombre y apellidos) solo los actualiza, no los duplica.
     */
    public function run(): void
    {
        // dias_trabajo: 1 = lunes ... 7 = domingo
        $doctores = [
            ['nombre' => 'Ana',   'apellidos' => 'Martínez', 'especialidad' => 'Medicina general',    'telefono' => '5510000001', 'email' => 'ana.martinez@healthypets.com',  'dias_trabajo' => '1,2,3,4,5', 'hora_entrada' => '08:00:00', 'hora_salida' => '14:00:00'],
            ['nombre' => 'Diego', 'apellidos' => 'Ramírez',  'especialidad' => 'Cirugía veterinaria', 'telefono' => '5510000002', 'email' => 'diego.ramirez@healthypets.com', 'dias_trabajo' => '1,3,5',     'hora_entrada' => '10:00:00', 'hora_salida' => '16:00:00'],
            ['nombre' => 'Sofía', 'apellidos' => 'Castro',   'especialidad' => 'Medicina felina',     'telefono' => '5510000003', 'email' => 'sofia.castro@healthypets.com',  'dias_trabajo' => '2,4,6',     'hora_entrada' => '09:00:00', 'hora_salida' => '15:00:00'],
        ];

        foreach ($doctores as $doctor) {
            DB::table('veterinario')->updateOrInsert(
                ['nombre' => $doctor['nombre'], 'apellidos' => $doctor['apellidos']],
                $doctor + ['password' => Hash::make('doctor123')]
            );
        }
    }
}
