<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crea la tabla de clientes (cada dueño con un ID fijo, ej. HP-0001) y liga cada mascota a su cliente.
     *
     * Con los datos que ya existían:
     * - Los dueños con el mismo teléfono, o con el mismo nombre completo, quedan como un solo cliente.
     * - Las mascotas repetidas de un mismo cliente (mismo nombre y especie) se unen en un solo expediente:
     *   sus citas, notas y vacunas pasan a la mascota que se registró primero.
     * La unión de repetidos no se deshace al revertir la migración.
     */
    public function up(): void
    {
        Schema::create('cliente', function (Blueprint $table) {
            $table->id('id_cliente');
            $table->string('nombre');
            $table->string('apellidos')->default('');
            $table->string('telefono', 20)->nullable()->unique();
        });

        Schema::table('mascota_paciente', function (Blueprint $table) {
            $table->foreignId('id_cliente')->nullable()
                ->constrained('cliente', 'id_cliente')
                ->nullOnDelete();
        });

        $this->ordenarDatosExistentes();
    }

    /**
     * Junta los dueños en clientes y une las mascotas repetidas (las que todavía no tienen cliente).
     */
    public function ordenarDatosExistentes(): void
    {
        DB::transaction(function () {
            $this->crearClientesDeLosDuenos();
            $this->unirMascotasRepetidas();
        });
    }

    public function down(): void
    {
        // en SQLite quitar la columna rehace la tabla, y eso choca con las llaves de citas si no se apagan
        Schema::withoutForeignKeyConstraints(function () {
            Schema::table('mascota_paciente', function (Blueprint $table) {
                $table->dropConstrainedForeignId('id_cliente');
            });

            Schema::dropIfExists('cliente');
        });
    }

    /**
     * Arma un cliente por cada dueño distinto (por teléfono o, si no hay, por nombre completo).
     */
    private function crearClientesDeLosDuenos(): void
    {
        /** @var array<string, int> $clientes clave (tel:... o nombre:...) => id_cliente */
        $clientes = [];
        /** @var array<int, string|null> $telefonos id_cliente => teléfono guardado */
        $telefonos = [];

        $mascotas = DB::table('mascota_paciente')->whereNull('id_cliente')->orderBy('id_mascota')->get();

        foreach ($mascotas as $mascota) {
            $dueno = DB::table('dueno_mascota')->where('id_mascota', $mascota->id_mascota)->orderBy('id_dueno')->first();

            if (! $dueno || trim($dueno->nombre.' '.$dueno->apellidos) === '') {
                continue;
            }

            $telefono = preg_replace('/\D/', '', (string) $dueno->telefono);
            $telefono = strlen($telefono) === 10 ? $telefono : null;
            $claveTelefono = $telefono ? 'tel:'.$telefono : null;
            $claveNombre = 'nombre:'.mb_strtolower(preg_replace('/\s+/', ' ', trim($dueno->nombre.' '.$dueno->apellidos)));

            $idCliente = $claveTelefono ? ($clientes[$claveTelefono] ?? null) : null;

            // por nombre solo si ese cliente no tiene otro teléfono distinto
            if (! $idCliente && isset($clientes[$claveNombre])) {
                $candidato = $clientes[$claveNombre];
                if (! $telefono || ! $telefonos[$candidato] || $telefonos[$candidato] === $telefono) {
                    $idCliente = $candidato;
                }
            }

            if (! $idCliente) {
                $idCliente = DB::table('cliente')->insertGetId([
                    'nombre' => trim($dueno->nombre),
                    'apellidos' => trim((string) $dueno->apellidos),
                    'telefono' => $telefono,
                ], 'id_cliente');
                $telefonos[$idCliente] = $telefono;
            } elseif ($telefono && ! $telefonos[$idCliente]) {
                DB::table('cliente')->where('id_cliente', $idCliente)->update(['telefono' => $telefono]);
                $telefonos[$idCliente] = $telefono;
            }

            if ($claveTelefono) {
                $clientes[$claveTelefono] = $idCliente;
            }
            $clientes[$claveNombre] ??= $idCliente;

            DB::table('mascota_paciente')->where('id_mascota', $mascota->id_mascota)->update(['id_cliente' => $idCliente]);
        }
    }

    /**
     * Une las mascotas del mismo cliente con el mismo nombre y especie en la que se registró primero.
     */
    private function unirMascotasRepetidas(): void
    {
        $grupos = DB::table('mascota_paciente')
            ->whereNotNull('id_cliente')
            ->orderBy('id_mascota')
            ->get()
            ->groupBy(fn ($mascota) => $mascota->id_cliente.'|'.mb_strtolower(trim($mascota->nombre)).'|'.mb_strtolower(trim($mascota->especie)));

        foreach ($grupos as $mascotas) {
            $principal = $mascotas->shift();

            foreach ($mascotas as $repetida) {
                DB::table('citas')->where('paciente', $repetida->id_mascota)->update(['paciente' => $principal->id_mascota]);
                DB::table('nota_consulta')->where('id_mascota', $repetida->id_mascota)->update(['id_mascota' => $principal->id_mascota]);
                DB::table('vacuna')->where('id_mascota', $repetida->id_mascota)->update(['id_mascota' => $principal->id_mascota]);

                // si a la principal le faltaba algún dato, se toma de la repetida
                $faltantes = collect(['raza', 'fecha_nacimiento', 'peso'])
                    ->filter(fn ($campo) => empty($principal->{$campo}) && ! empty($repetida->{$campo}))
                    ->mapWithKeys(fn ($campo) => [$campo => $repetida->{$campo}])
                    ->all();

                if ($faltantes) {
                    DB::table('mascota_paciente')->where('id_mascota', $principal->id_mascota)->update($faltantes);
                    foreach ($faltantes as $campo => $valor) {
                        $principal->{$campo} = $valor;
                    }
                }

                DB::table('dueno_mascota')->where('id_mascota', $repetida->id_mascota)->delete();
                DB::table('mascota_paciente')->where('id_mascota', $repetida->id_mascota)->delete();
            }
        }
    }
};
