<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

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

function crearCita(int $idVeterinario, string $fechaHora, string $estado = 'programada'): int
{
    $idMascota = DB::table('mascota_paciente')->insertGetId(['nombre' => 'Firulais', 'especie' => 'Perro']);
    $idServicio = DB::table('servicio')->insertGetId(['nombre_servicio' => 'Consulta general']);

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

beforeEach(function () {
    // lunes 7 de diciembre de 2026, 9:00
    $this->travelTo(now()->setDate(2026, 12, 7)->setTime(9, 0));
    $this->idEmpleado = crearVeterinario(['nombre' => 'Cuenta', 'apellidos' => 'Recepción']);
    $this->withSession(['veterinario_id' => $this->idEmpleado]);
});

test('el dashboard solo muestra los doctores que atienden ese día', function () {
    crearVeterinario(['nombre' => 'Doctoralunes', 'dias_trabajo' => '1,3', 'hora_entrada' => '08:00:00', 'hora_salida' => '12:00:00']);
    crearVeterinario(['nombre' => 'Doctoramartes', 'dias_trabajo' => '2', 'hora_entrada' => '08:00:00', 'hora_salida' => '12:00:00']);

    $respuesta = $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Doctoralunes')
        ->assertDontSee('Doctoramartes');

    // la cuenta de empleado (sin días) no sale como doctor
    expect($respuesta->viewData('doctores')->pluck('nombre')->all())->toBe(['Doctoralunes']);
});

test('el dashboard muestra las citas de hoy del doctor y las citas en espera', function () {
    $idDoctor = crearVeterinario(['dias_trabajo' => '1', 'hora_entrada' => '08:00:00', 'hora_salida' => '12:00:00']);
    crearCita($idDoctor, '2026-12-07 10:00:00');
    crearCita($idDoctor, '2026-12-07 08:00:00', 'atendida');

    $respuesta = $this->get(route('dashboard'))->assertOk();

    expect($respuesta->viewData('citasEnEspera'))->toBe(1);
    $doctor = $respuesta->viewData('doctores')->first();
    expect($doctor->citas)->toHaveCount(2)
        ->and($doctor->pendientes)->toBe(1)
        ->and($doctor->semana)->toHaveCount(7);
});

test('la disponibilidad marca como ocupadas las horas tomadas y bloquea al doctor que no atiende', function () {
    $idDoctor = crearVeterinario(['dias_trabajo' => '1', 'hora_entrada' => '10:00:00', 'hora_salida' => '11:00:00']);
    $idOtro = crearVeterinario(['dias_trabajo' => '2', 'hora_entrada' => '10:00:00', 'hora_salida' => '11:00:00']);
    crearCita($idDoctor, '2026-12-07 10:00:00');

    $respuesta = $this->getJson(route('citas.disponibilidad', ['fecha' => '2026-12-07']))->assertOk();

    $doctores = collect($respuesta->json('veterinarios'))->keyBy('id');
    expect($doctores)->toHaveCount(2)
        ->and($doctores[$idDoctor]['horas'])->toBe([
            ['hora' => '10:00', 'libre' => false, 'motivo' => 'Ocupada'],
            ['hora' => '10:30', 'libre' => true, 'motivo' => null],
        ])
        ->and($doctores[$idDoctor]['lleno'])->toBeFalse()
        ->and($doctores[$idOtro]['trabaja'])->toBeFalse();
});

test('un doctor con todas sus horas ocupadas sale como lleno', function () {
    $idDoctor = crearVeterinario(['dias_trabajo' => '1', 'hora_entrada' => '10:00:00', 'hora_salida' => '10:30:00']);
    crearCita($idDoctor, '2026-12-07 10:00:00');

    $respuesta = $this->getJson(route('citas.disponibilidad', ['fecha' => '2026-12-07']));

    expect($respuesta->json('veterinarios.0.lleno'))->toBeTrue();
});

test('se agenda una cita en una hora libre', function () {
    $idDoctor = crearVeterinario(['dias_trabajo' => '1', 'hora_entrada' => '10:00:00', 'hora_salida' => '12:00:00']);

    $this->post(route('citas.store'), datosCita($idDoctor, '2026-12-07', '10:30'))
        ->assertRedirect(route('citaex'));

    $this->assertDatabaseHas('citas', [
        'veterinario_asignado' => $idDoctor,
        'fecha_hora' => '2026-12-07 10:30:00',
        'estado' => 'programada',
    ]);
    $this->assertDatabaseHas('mascota_paciente', ['nombre' => 'Michi', 'especie' => 'Gato']);
    $this->assertDatabaseHas('dueno_mascota', ['nombre' => 'Laura', 'apellidos' => 'Pérez']);
});

test('no se puede agendar dos veces la misma hora con el mismo doctor', function () {
    $idDoctor = crearVeterinario(['dias_trabajo' => '1', 'hora_entrada' => '10:00:00', 'hora_salida' => '12:00:00']);
    crearCita($idDoctor, '2026-12-07 10:00:00');

    $this->post(route('citas.store'), datosCita($idDoctor, '2026-12-07', '10:00'))
        ->assertSessionHasErrors('hora');

    expect(DB::table('citas')->count())->toBe(1);
});

test('no se puede agendar con un doctor el día que no atiende ni a una hora fuera de su horario', function () {
    $idDoctor = crearVeterinario(['dias_trabajo' => '2', 'hora_entrada' => '10:00:00', 'hora_salida' => '12:00:00']);

    $this->post(route('citas.store'), datosCita($idDoctor, '2026-12-07', '10:00'))
        ->assertSessionHasErrors('veterinario_asignado');

    $this->post(route('citas.store'), datosCita($idDoctor, '2026-12-08', '12:00'))
        ->assertSessionHasErrors('hora');

    expect(DB::table('citas')->count())->toBe(0);
});

test('mis citas acomoda las citas en tres columnas según su estado', function () {
    $idDoctor = crearVeterinario(['dias_trabajo' => '1', 'hora_entrada' => '08:00:00', 'hora_salida' => '12:00:00']);
    crearCita($idDoctor, '2026-12-07 08:00:00');
    crearCita($idDoctor, '2026-12-07 08:30:00', 'en_proceso');
    crearCita($idDoctor, '2026-12-07 09:00:00', 'atendida');

    $columnas = $this->get(route('citas'))->assertOk()->viewData('columnas');

    expect($columnas['programada'])->toHaveCount(1)
        ->and($columnas['en_proceso'])->toHaveCount(1)
        ->and($columnas['atendida'])->toHaveCount(1);
});

test('se puede cambiar el estado de una cita', function () {
    $idDoctor = crearVeterinario(['dias_trabajo' => '1', 'hora_entrada' => '08:00:00', 'hora_salida' => '12:00:00']);
    $idCita = crearCita($idDoctor, '2026-12-07 10:00:00');

    $this->patch(route('citas.estado', $idCita), ['estado' => 'en_proceso'])->assertRedirect();
    $this->assertDatabaseHas('citas', ['id_cita' => $idCita, 'estado' => 'en_proceso']);

    $this->patch(route('citas.estado', $idCita), ['estado' => 'inventado'])->assertSessionHasErrors('estado');
    $this->assertDatabaseHas('citas', ['id_cita' => $idCita, 'estado' => 'en_proceso']);
});

test('cancelar una cita la quita y libera la hora', function () {
    $idDoctor = crearVeterinario(['dias_trabajo' => '1', 'hora_entrada' => '10:00:00', 'hora_salida' => '12:00:00']);
    $this->post(route('citas.store'), datosCita($idDoctor, '2026-12-07', '10:00'));
    $idCita = DB::table('citas')->value('id_cita');

    $this->delete(route('citas.destroy', $idCita))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('citas', ['id_cita' => $idCita]);
    $this->assertDatabaseMissing('horario', ['id_cita' => $idCita]);
});

test('el registro guarda los días y el horario de un doctor', function () {
    $this->post(route('registro.store'), [
        'nombre' => 'Nuevo',
        'apellidos' => 'Doctor',
        'especialidad' => 'Dermatología',
        'telefono' => '5512345678',
        'email' => 'nuevo.doctor@example.com',
        'password' => 'secreto123',
        'password_confirmation' => 'secreto123',
        'dias_trabajo' => ['5', '1'],
        'hora_entrada' => '09:00',
        'hora_salida' => '13:00',
    ])->assertRedirect(route('login'));

    $this->assertDatabaseHas('veterinario', [
        'email' => 'nuevo.doctor@example.com',
        'dias_trabajo' => '1,5',
        'hora_entrada' => '09:00:00',
        'hora_salida' => '13:00:00',
    ]);
});
