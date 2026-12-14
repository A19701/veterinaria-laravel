<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Crea un registro en veterinario. Sin días es una cuenta de empleado.
 *
 * @param  array<string, mixed>  $datos
 */
function crearVeterinario(array $datos = []): int
{
    return DB::table('veterinario')->insertGetId($datos + [
        'nombre' => fake()->firstName(),
        'apellidos' => fake()->lastName(),
        'especialidad' => 'Medicina general',
        'email' => fake()->unique()->safeEmail(),
        'password' => Hash::make('secreto'),
    ]);
}

/**
 * Crea una cita; si no se da la mascota se crea una nueva sin dueño.
 */
function crearCita(int $idVeterinario, string $fechaHora, string $estado = 'programada', ?int $idMascota = null, string $servicio = 'Consulta general'): int
{
    $idMascota ??= DB::table('mascota_paciente')->insertGetId(['nombre' => 'Firulais', 'especie' => 'Perro'], 'id_mascota');
    $idServicio = DB::table('servicio')->where('nombre_servicio', $servicio)->value('id_servicio')
        ?? DB::table('servicio')->insertGetId(['nombre_servicio' => $servicio], 'id_servicio');

    return DB::table('citas')->insertGetId([
        'fecha_hora' => $fechaHora,
        'veterinario_asignado' => $idVeterinario,
        'paciente' => $idMascota,
        'servicio' => $idServicio,
        'estado' => $estado,
    ]);
}

/**
 * @return array<string, string>
 */
function datosCita(int $idVeterinario, string $fecha, string $hora): array
{
    return [
        'dueno' => 'Laura Pérez',
        'motivo' => 'general',
        'mascota' => 'Michi',
        'especie' => 'gato',
        'raza' => 'Siamés',
        'fecha' => $fecha,
        'veterinario_asignado' => $idVeterinario,
        'hora' => $hora,
    ];
}

/**
 * Crea una mascota dentro de un cliente (nuevo, o el que se indique) y regresa el id de la mascota.
 */
function crearMascota(string $nombre = 'Firulais', ?string $telefono = '5512345678', ?int $idCliente = null): int
{
    // el teléfono no se repite entre clientes: si ya lo tiene otro, se usa uno distinto
    if ($telefono && DB::table('cliente')->where('telefono', $telefono)->exists()) {
        $telefono = '55'.fake()->unique()->numerify('########');
    }

    $idCliente ??= DB::table('cliente')->insertGetId(['nombre' => 'Laura', 'apellidos' => 'Pérez', 'telefono' => $telefono], 'id_cliente');
    $cliente = DB::table('cliente')->where('id_cliente', $idCliente)->first();

    $idMascota = DB::table('mascota_paciente')->insertGetId(['nombre' => $nombre, 'especie' => 'Perro', 'raza' => 'Mestizo', 'id_cliente' => $idCliente], 'id_mascota');
    DB::table('dueno_mascota')->insert(['nombre' => $cliente->nombre, 'apellidos' => $cliente->apellidos, 'telefono' => $cliente->telefono, 'id_mascota' => $idMascota]);

    return $idMascota;
}
