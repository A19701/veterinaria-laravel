<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DoctoresSeeder extends Seeder
{
    /**
     * Agrega los doctores de ejemplo a la tabla veterinario.
     * Si ya existen (mismo nombre y apellidos) solo los actualiza, no los duplica.
     */
    public function run(): void
    {
        $doctores = [
            ['nombre' => 'Ana',   'apellidos' => 'Martínez', 'especialidad' => 'Medicina general',    'telefono' => '5510000001', 'email' => 'ana.martinez@healthypets.com'],
            ['nombre' => 'Diego', 'apellidos' => 'Ramírez',  'especialidad' => 'Cirugía veterinaria', 'telefono' => '5510000002', 'email' => 'diego.ramirez@healthypets.com'],
            ['nombre' => 'Sofía', 'apellidos' => 'Castro',   'especialidad' => 'Medicina felina',     'telefono' => '5510000003', 'email' => 'sofia.castro@healthypets.com'],
        ];

        foreach ($doctores as $doctor) {
            DB::table('veterinario')->updateOrInsert(
                ['nombre' => $doctor['nombre'], 'apellidos' => $doctor['apellidos']],
                $doctor + ['password' => Hash::make('doctor123')]
            );
        }
    }
}
