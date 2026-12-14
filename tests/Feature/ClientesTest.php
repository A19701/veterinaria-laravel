<?php

use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    // lunes 7 de diciembre de 2026, 9:00
    $this->travelTo(now()->setDate(2026, 12, 7)->setTime(9, 0));
    $this->idEmpleado = crearVeterinario(['nombre' => 'Cuenta', 'apellidos' => 'Recepción']);
    $this->withSession(['veterinario_id' => $this->idEmpleado]);
    $this->idDoctor = crearVeterinario(['dias_trabajo' => '1,2', 'hora_entrada' => '10:00:00', 'hora_salida' => '13:00:00']);
});

test('el ID de cliente se muestra como HP-0001 y se reconoce al escribirlo', function () {
    expect(Cliente::folio(7))->toBe('HP-0007')
        ->and(Cliente::idDesdeFolio('HP-0007'))->toBe(7)
        ->and(Cliente::idDesdeFolio('hp7'))->toBe(7)
        ->and(Cliente::idDesdeFolio('Firulais'))->toBeNull();
});

test('al agendar dos veces con el mismo teléfono queda un solo cliente y una sola mascota', function () {
    $this->post(route('citas.store'), datosCita($this->idDoctor, '2026-12-07', '10:00') + ['telefono' => '5511112222']);
    $this->post(route('citas.store'), datosCita($this->idDoctor, '2026-12-08', '10:00') + ['telefono' => '5511112222']);

    expect(DB::table('cliente')->count())->toBe(1)
        ->and(DB::table('mascota_paciente')->count())->toBe(1)
        ->and(DB::table('citas')->distinct()->pluck('paciente')->all())->toHaveCount(1);
});

test('sin teléfono, el mismo dueño con la misma mascota tampoco se duplica', function () {
    $this->post(route('citas.store'), datosCita($this->idDoctor, '2026-12-07', '10:00'));
    $this->post(route('citas.store'), datosCita($this->idDoctor, '2026-12-08', '10:00'));

    expect(DB::table('cliente')->count())->toBe(1)
        ->and(DB::table('mascota_paciente')->count())->toBe(1);
});

test('una mascota nueva de un cliente que ya existe queda dentro de ese cliente', function () {
    $idRocky = crearMascota('Rocky');
    $idCliente = DB::table('mascota_paciente')->where('id_mascota', $idRocky)->value('id_cliente');

    $this->post(route('citas.store'), [
        'id_cliente' => $idCliente,
        'mascota' => 'Pelusa',
        'especie' => 'gato',
        'raza' => 'Siamés',
        'motivo' => 'general',
        'fecha' => '2026-12-07',
        'veterinario_asignado' => $this->idDoctor,
        'hora' => '10:00',
    ])->assertRedirect(route('citaex'));

    expect(DB::table('cliente')->count())->toBe(1)
        ->and(DB::table('mascota_paciente')->where('id_cliente', $idCliente)->pluck('nombre')->sort()->values()->all())
        ->toBe(['Pelusa', 'Rocky']);
});

test('el buscador encuentra al cliente por ID, teléfono, nombre o mascota', function () {
    $idRocky = crearMascota('Rocky', '5533334444');
    $idCliente = DB::table('mascota_paciente')->where('id_mascota', $idRocky)->value('id_cliente');

    foreach (['HP-'.str_pad($idCliente, 4, '0', STR_PAD_LEFT), '5533334444', 'laura pér', 'rock'] as $texto) {
        $this->getJson(route('clientes.buscar', ['q' => $texto]))
            ->assertOk()
            ->assertJsonPath('clientes.0.id', $idCliente)
            ->assertJsonPath('clientes.0.mascotas.0.nombre', 'Rocky');
    }

    $this->getJson(route('clientes.buscar', ['q' => 'nadie']))->assertJsonCount(0, 'clientes');
});

test('el expediente y mis citas se pueden buscar por el ID de cliente', function () {
    $idRocky = crearMascota('Rocky');
    crearCita($this->idDoctor, '2026-12-07 10:00:00', 'programada', $idRocky);
    crearCita($this->idDoctor, '2026-12-07 10:30:00', 'programada', crearMascota('Pelusa'));
    $folio = Cliente::folio(DB::table('mascota_paciente')->where('id_mascota', $idRocky)->value('id_cliente'));

    $columnas = $this->get(route('citas', ['buscar' => $folio]))->assertOk()->viewData('columnas');
    expect($columnas['programada']->pluck('mascota_nombre')->values()->all())->toBe(['Rocky']);

    $this->get(route('pacientes.show', $idRocky))->assertOk()->assertSee($folio);
    $this->get(route('citas.comprobante', DB::table('citas')->value('id_cita')))->assertSee($folio);
});

test('con los datos que ya existían, la migración junta los dueños y une las mascotas repetidas', function () {
    // como quedaba antes: cada cita capturada a mano creaba otra mascota y otro dueño
    $crear = function (string $mascota, string $dueno, ?string $telefono, ?string $raza = null): int {
        $id = DB::table('mascota_paciente')->insertGetId(['nombre' => $mascota, 'especie' => 'Perro', 'raza' => $raza], 'id_mascota');
        DB::table('dueno_mascota')->insert(['nombre' => explode(' ', $dueno)[0], 'apellidos' => explode(' ', $dueno)[1] ?? '', 'telefono' => $telefono, 'id_mascota' => $id]);

        return $id;
    };

    $buddyViejo = $crear('Buddy', 'Alexis Islas', null);
    $buddyNuevo = $crear('buddy', 'Alexis Islas', '2222222222', 'Golden Retriever');
    $otroDueno = $crear('Max', 'Ana Ruiz', '5599990000');
    $citaVieja = crearCita($this->idDoctor, '2026-11-30 10:00:00', 'atendida', $buddyViejo);
    $citaNueva = crearCita($this->idDoctor, '2026-12-08 10:00:00', 'programada', $buddyNuevo);

    // lo mismo que hace la migración al subirse con los datos que ya había
    (require database_path('migrations/2026_12_14_150117_create_cliente_table.php'))->ordenarDatosExistentes();

    expect(DB::table('cliente')->count())->toBe(2)
        ->and(DB::table('mascota_paciente')->count())->toBe(2)
        ->and(DB::table('citas')->whereIn('id_cita', [$citaVieja, $citaNueva])->distinct()->pluck('paciente')->all())->toBe([$buddyViejo]);

    $buddy = DB::table('mascota_paciente')->where('id_mascota', $buddyViejo)->first();
    $cliente = DB::table('cliente')->where('id_cliente', $buddy->id_cliente)->first();

    expect($buddy->raza)->toBe('Golden Retriever')
        ->and($cliente->telefono)->toBe('2222222222')
        ->and(DB::table('mascota_paciente')->where('id_mascota', $otroDueno)->value('id_cliente'))->not->toBe($buddy->id_cliente);
});
