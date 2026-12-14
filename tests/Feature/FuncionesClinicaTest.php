<?php

use App\Models\DuenoMascota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    // lunes 7 de diciembre de 2026, 9:00
    $this->travelTo(now()->setDate(2026, 12, 7)->setTime(9, 0));
    $this->idEmpleado = crearVeterinario(['nombre' => 'Cuenta', 'apellidos' => 'Recepción']);
    $this->withSession(['veterinario_id' => $this->idEmpleado]);
});

// --- Páginas públicas ---

test('la página de bienvenida muestra a los doctores y el login está en /login', function () {
    $this->flushSession();
    crearVeterinario(['nombre' => 'Doctorapublica', 'dias_trabajo' => '1,3', 'hora_entrada' => '08:00:00', 'hora_salida' => '12:00:00']);

    $this->get(route('bienvenida'))
        ->assertOk()
        ->assertSee('Doctorapublica')
        ->assertDontSee('Recepción');

    $this->get(route('login'))->assertOk()->assertSee('Iniciar sesión');
});

test('una página que no existe muestra el error 404 de la clínica', function () {
    $this->get('/esta-pagina-no-existe')
        ->assertNotFound()
        ->assertSee('Esta página se fue a pasear');
});

test('las pantallas nuevas piden iniciar sesión', function () {
    $this->flushSession();

    foreach (['pacientes', 'reportes'] as $ruta) {
        $this->get(route($ruta))->assertRedirect(route('login'));
    }
});

// --- Agendar con teléfono y con un paciente que ya existe ---

test('al agendar se guarda el teléfono del dueño', function () {
    $idDoctor = crearVeterinario(['dias_trabajo' => '1', 'hora_entrada' => '10:00:00', 'hora_salida' => '12:00:00']);

    $this->post(route('citas.store'), datosCita($idDoctor, '2026-12-07', '10:00') + ['telefono' => '5598765432'])
        ->assertRedirect(route('citaex'));

    $this->assertDatabaseHas('dueno_mascota', ['nombre' => 'Laura', 'telefono' => '5598765432']);
});

test('se puede agendar para una mascota que ya vino sin volver a capturarla', function () {
    $idDoctor = crearVeterinario(['dias_trabajo' => '1', 'hora_entrada' => '10:00:00', 'hora_salida' => '12:00:00']);
    $idMascota = crearMascota('Rocky');

    $this->get(route('home', ['mascota' => $idMascota]))->assertOk()->assertSee('Rocky');

    $this->post(route('citas.store'), [
        'id_mascota' => $idMascota,
        'motivo' => 'vacunacion',
        'fecha' => '2026-12-07',
        'veterinario_asignado' => $idDoctor,
        'hora' => '10:30',
    ])->assertRedirect(route('citaex'));

    expect(DB::table('mascota_paciente')->count())->toBe(1)
        ->and(DB::table('citas')->value('paciente'))->toBe($idMascota);
});

test('la confirmación muestra el botón de WhatsApp cuando el dueño tiene teléfono', function () {
    $idDoctor = crearVeterinario(['dias_trabajo' => '1', 'hora_entrada' => '10:00:00', 'hora_salida' => '12:00:00']);

    $this->post(route('citas.store'), datosCita($idDoctor, '2026-12-07', '10:00') + ['telefono' => '5598765432']);

    $this->get(route('citaex'))
        ->assertOk()
        ->assertSee('https://wa.me/525598765432', false);
});

test('el enlace de WhatsApp agrega el 52 y rechaza números incompletos', function () {
    expect(DuenoMascota::enlaceWhatsApp('55 1234 5678', 'Hola'))->toBe('https://wa.me/525512345678?text=Hola')
        ->and(DuenoMascota::enlaceWhatsApp('12345', 'Hola'))->toBeNull()
        ->and(DuenoMascota::enlaceWhatsApp(null, 'Hola'))->toBeNull();
});

// --- Mis citas: buscar y filtrar ---

test('mis citas se puede buscar por mascota y filtrar por doctor', function () {
    $idAna = crearVeterinario(['nombre' => 'Ana', 'dias_trabajo' => '1', 'hora_entrada' => '08:00:00', 'hora_salida' => '12:00:00']);
    $idLuis = crearVeterinario(['nombre' => 'Luis', 'dias_trabajo' => '1', 'hora_entrada' => '08:00:00', 'hora_salida' => '12:00:00']);
    crearCita($idAna, '2026-12-07 10:00:00', 'programada', crearMascota('Rocky'));
    crearCita($idLuis, '2026-12-07 10:00:00', 'programada', crearMascota('Pelusa'));

    $porNombre = $this->get(route('citas', ['buscar' => 'rock']))->assertOk()->viewData('columnas');
    expect($porNombre['programada']->pluck('mascota_nombre')->all())->toBe(['Rocky']);

    $porDoctor = $this->get(route('citas', ['veterinario' => $idLuis]))->viewData('columnas');
    expect($porDoctor['programada']->pluck('mascota_nombre')->values()->all())->toBe(['Pelusa']);
});

// --- Reprogramar ---

test('una cita en espera se reprograma a otra hora libre y libera la anterior', function () {
    $idDoctor = crearVeterinario(['dias_trabajo' => '1,2', 'hora_entrada' => '10:00:00', 'hora_salida' => '12:00:00']);
    $this->post(route('citas.store'), datosCita($idDoctor, '2026-12-07', '10:00'));
    $idCita = DB::table('citas')->value('id_cita');

    $this->get(route('citas.reprogramar', $idCita))->assertOk()->assertSee('Michi');

    $this->patch(route('citas.reprogramar.guardar', $idCita), [
        'fecha' => '2026-12-08',
        'veterinario_asignado' => $idDoctor,
        'hora' => '11:00',
    ])->assertRedirect(route('citas'))->assertSessionHas('success');

    $this->assertDatabaseHas('citas', ['id_cita' => $idCita, 'fecha_hora' => '2026-12-08 11:00:00']);

    $horas = $this->getJson(route('citas.disponibilidad', ['fecha' => '2026-12-07']))->json('veterinarios.0.horas');
    expect(collect($horas)->firstWhere('hora', '10:00')['libre'])->toBeTrue();
});

test('no se puede reprogramar a una hora ocupada ni una cita que ya se atendió', function () {
    $idDoctor = crearVeterinario(['dias_trabajo' => '1', 'hora_entrada' => '10:00:00', 'hora_salida' => '12:00:00']);
    $idCita = crearCita($idDoctor, '2026-12-07 10:00:00');
    crearCita($idDoctor, '2026-12-07 11:00:00');
    $idAtendida = crearCita($idDoctor, '2026-12-07 11:30:00', 'atendida');

    $this->patch(route('citas.reprogramar.guardar', $idCita), [
        'fecha' => '2026-12-07', 'veterinario_asignado' => $idDoctor, 'hora' => '11:00',
    ])->assertSessionHasErrors('hora');

    $this->patch(route('citas.reprogramar.guardar', $idAtendida), [
        'fecha' => '2026-12-07', 'veterinario_asignado' => $idDoctor, 'hora' => '10:30',
    ])->assertSessionHasErrors('estado');

    $this->assertDatabaseHas('citas', ['id_cita' => $idCita, 'fecha_hora' => '2026-12-07 10:00:00']);
    $this->assertDatabaseHas('citas', ['id_cita' => $idAtendida, 'fecha_hora' => '2026-12-07 11:30:00']);
});

// --- Comprobante ---

test('el comprobante muestra los datos de la cita', function () {
    $idDoctor = crearVeterinario(['nombre' => 'Sofía', 'dias_trabajo' => '1', 'hora_entrada' => '10:00:00', 'hora_salida' => '12:00:00']);
    $idCita = crearCita($idDoctor, '2026-12-07 10:00:00', 'programada', crearMascota('Rocky'));

    $this->get(route('citas.comprobante', $idCita))
        ->assertOk()
        ->assertSee('Rocky')
        ->assertSee('Sofía')
        ->assertSee('5512345678');

    $this->get(route('citas.comprobante', 9999))->assertRedirect(route('citas'));
});

// --- Pacientes y expediente ---

test('el directorio de pacientes se puede buscar por dueño', function () {
    crearMascota('Rocky');
    $idPelusa = crearMascota('Pelusa');
    DB::table('cliente')
        ->where('id_cliente', DB::table('mascota_paciente')->where('id_mascota', $idPelusa)->value('id_cliente'))
        ->update(['nombre' => 'Marco']);

    $mascotas = $this->get(route('pacientes', ['buscar' => 'marco']))->assertOk()->viewData('mascotas');

    expect(collect($mascotas->items())->pluck('nombre')->all())->toBe(['Pelusa']);
});

test('el expediente guarda notas del doctor y actualiza el peso', function () {
    $idMascota = crearMascota('Rocky');

    $this->post(route('pacientes.notas', $idMascota), [
        'fecha' => '2026-12-07',
        'peso' => '12.5',
        'diagnostico' => 'Otitis leve',
        'tratamiento' => 'Gotas cada 12 horas',
    ])->assertRedirect(route('pacientes.show', $idMascota));

    $this->assertDatabaseHas('nota_consulta', ['id_mascota' => $idMascota, 'diagnostico' => 'Otitis leve', 'id_veterinario' => $this->idEmpleado]);
    expect((float) DB::table('mascota_paciente')->where('id_mascota', $idMascota)->value('peso'))->toBe(12.5);

    $this->get(route('pacientes.show', $idMascota))->assertOk()->assertSee('Otitis leve');

    $this->post(route('pacientes.notas', $idMascota), ['fecha' => '2026-12-07'])->assertSessionHasErrors('diagnostico');
});

test('las vacunas vencidas o próximas salen en el directorio y la renovada ya no', function () {
    $idRocky = crearMascota('Rocky');
    $idPelusa = crearMascota('Pelusa');

    $this->post(route('pacientes.vacunas', $idRocky), [
        'vacuna' => 'Rabia', 'fecha_aplicacion' => '2025-12-01', 'proxima_dosis' => '2026-12-01',
    ])->assertRedirect(route('pacientes.show', $idRocky));

    // Pelusa ya tiene su refuerzo, así que la vacuna anterior no debe avisar
    DB::table('vacuna')->insert(['id_mascota' => $idPelusa, 'nombre' => 'Rabia', 'fecha_aplicacion' => '2025-12-01', 'proxima_dosis' => '2026-12-01']);
    DB::table('vacuna')->insert(['id_mascota' => $idPelusa, 'nombre' => 'Rabia', 'fecha_aplicacion' => '2026-12-05', 'proxima_dosis' => '2027-12-05']);

    $vacunas = $this->get(route('pacientes'))->assertOk()->viewData('vacunasPorVencer');

    expect($vacunas)->toHaveCount(1)
        ->and($vacunas->first()->mascota_nombre)->toBe('Rocky')
        ->and($vacunas->first()->estado_dosis)->toBe('vencida')
        ->and($vacunas->first()->whatsapp)->toStartWith('https://wa.me/52');

    $this->post(route('pacientes.vacunas', $idRocky), [
        'vacuna' => 'Rabia', 'fecha_aplicacion' => '2026-12-07', 'proxima_dosis' => '2026-12-01',
    ])->assertSessionHasErrors('proxima_dosis');
});

test('se pueden editar los datos de la mascota y el teléfono del dueño', function () {
    $idMascota = crearMascota('Rocky', null);

    $this->patch(route('pacientes.update', $idMascota), [
        'nombre' => 'Rocky Jr',
        'especie' => 'Perro',
        'raza' => 'Beagle',
        'fecha_nacimiento' => '2022-05-10',
        'peso' => '9.8',
        'dueno_nombre' => 'Laura',
        'dueno_apellidos' => 'Pérez',
        'telefono' => '5511112222',
    ])->assertRedirect(route('pacientes.show', $idMascota));

    $this->assertDatabaseHas('mascota_paciente', ['id_mascota' => $idMascota, 'nombre' => 'Rocky Jr', 'raza' => 'Beagle']);
    $this->assertDatabaseHas('dueno_mascota', ['id_mascota' => $idMascota, 'telefono' => '5511112222']);

    $this->get(route('pacientes.show', $idMascota))->assertOk()->assertSee('4 años');
});

// --- Reporte del mes ---

test('el reporte cuenta las citas del mes por estado, servicio, doctor y día', function () {
    $idAna = crearVeterinario(['nombre' => 'Ana', 'dias_trabajo' => '1', 'hora_entrada' => '08:00:00', 'hora_salida' => '12:00:00']);
    $idLuis = crearVeterinario(['nombre' => 'Luis', 'dias_trabajo' => '1', 'hora_entrada' => '08:00:00', 'hora_salida' => '12:00:00']);
    crearCita($idAna, '2026-12-07 08:00:00', 'atendida');
    crearCita($idAna, '2026-12-07 08:30:00', 'programada', null, 'Vacunación');
    crearCita($idLuis, '2026-12-14 09:00:00', 'atendida');
    crearCita($idLuis, '2026-11-20 09:00:00', 'atendida');

    $respuesta = $this->get(route('reportes', ['mes' => '2026-12']))->assertOk();

    expect($respuesta->viewData('total'))->toBe(3)
        ->and($respuesta->viewData('totalAnterior'))->toBe(1)
        ->and((int) $respuesta->viewData('porEstado')['atendida'])->toBe(2)
        ->and($respuesta->viewData('porServicio')->pluck('total', 'nombre')->map(fn ($total) => (int) $total)->all())
        ->toBe(['Consulta general' => 2, 'Vacunación' => 1])
        ->and($respuesta->viewData('porDoctor')->first()->nombre)->toBe('Ana')
        ->and($respuesta->viewData('porDia'))->toHaveCount(31)
        ->and($respuesta->viewData('porDia')[6]['total'])->toBe(2);

    $this->get(route('reportes', ['mes' => 'no-es-mes']))->assertSessionHasErrors('mes');
});
