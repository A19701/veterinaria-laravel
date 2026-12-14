<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\DuenoMascota;
use App\Models\Vacuna;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PacienteController extends Controller
{
    /**
     * GET /pacientes?buscar=...
     * Directorio de mascotas con su dueño, cuántas veces han venido y las vacunas que ya les tocan.
     */
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar', ''));

        $citasPorMascota = DB::table('citas')
            ->selectRaw('paciente, COUNT(*) as total_citas, MAX(fecha_hora) as ultima_cita')
            ->where('estado', '!=', 'cancelada')
            ->groupBy('paciente');

        $consulta = DB::table('mascota_paciente')
            ->leftJoin('cliente', 'cliente.id_cliente', '=', 'mascota_paciente.id_cliente')
            ->leftJoinSub($citasPorMascota, 'resumen_citas', 'resumen_citas.paciente', '=', 'mascota_paciente.id_mascota')
            ->select(
                'mascota_paciente.*',
                'cliente.nombre as dueno_nombre',
                'cliente.apellidos as dueno_apellidos',
                'cliente.telefono as dueno_telefono',
                'resumen_citas.total_citas',
                'resumen_citas.ultima_cita'
            );

        $idClienteBuscado = $buscar !== '' ? Cliente::idDesdeFolio($buscar) : null;

        if ($idClienteBuscado) {
            $consulta->where('mascota_paciente.id_cliente', $idClienteBuscado);
        } elseif ($buscar !== '') {
            $texto = '%'.mb_strtolower($buscar).'%';
            $consulta->where(function ($busqueda) use ($texto) {
                foreach (['mascota_paciente.nombre', 'mascota_paciente.raza', 'cliente.nombre', 'cliente.apellidos', 'cliente.telefono'] as $columna) {
                    $busqueda->orWhereRaw('LOWER('.$columna.') LIKE ?', [$texto]);
                }
            });
        }

        $mascotas = $consulta->orderBy('mascota_paciente.nombre')->orderBy('mascota_paciente.id_mascota')->paginate(24)->withQueryString();

        // vacunas vencidas o que tocan en los próximos días (la más reciente de cada tipo por mascota)
        $vacunasPorVencer = $this->vacunasPendientes()
            ->each(function ($vacuna) {
                $vacuna->whatsapp = DuenoMascota::enlaceWhatsApp($vacuna->dueno_telefono, $this->mensajeVacuna($vacuna));
            });

        $totales = [
            'mascotas' => DB::table('mascota_paciente')->count(),
            'clientes' => DB::table('cliente')->count(),
            'vacunas' => $vacunasPorVencer->count(),
        ];

        return view('pacientes.index', compact('mascotas', 'buscar', 'vacunasPorVencer', 'totales'));
    }

    /**
     * GET /pacientes/{id}
     * Expediente: datos de la mascota y su dueño, historial de citas, notas del doctor y vacunas.
     */
    public function show(int $id): View|RedirectResponse
    {
        $mascota = DB::table('mascota_paciente')->where('id_mascota', $id)->first();

        if (! $mascota) {
            return redirect()->route('pacientes')->withErrors(['paciente' => 'Ese paciente ya no existe.']);
        }

        $dueno = $mascota->id_cliente ? DB::table('cliente')->where('id_cliente', $mascota->id_cliente)->first() : null;

        // las demás mascotas del mismo cliente
        $otrasMascotas = $dueno
            ? DB::table('mascota_paciente')->where('id_cliente', $dueno->id_cliente)->where('id_mascota', '!=', $id)->orderBy('nombre')->get()
            : collect();

        $citas = Cita::consultaDetallada()
            ->where('citas.paciente', $id)
            ->where('citas.estado', '!=', 'cancelada')
            ->orderBy('citas.fecha_hora', 'desc')
            ->get()
            ->each(function ($cita) {
                $cita->whatsapp = DuenoMascota::enlaceWhatsApp($cita->dueno_telefono, Cita::mensajeRecordatorio($cita));
            });

        $notas = DB::table('nota_consulta')
            ->leftJoin('veterinario', 'veterinario.id_veterinario', '=', 'nota_consulta.id_veterinario')
            ->select('nota_consulta.*', 'veterinario.nombre as vet_nombre', 'veterinario.apellidos as vet_apellidos')
            ->where('nota_consulta.id_mascota', $id)
            ->orderBy('nota_consulta.fecha', 'desc')
            ->orderBy('nota_consulta.id_nota', 'desc')
            ->get();

        $vacunas = DB::table('vacuna')
            ->where('id_mascota', $id)
            ->orderBy('fecha_aplicacion', 'desc')
            ->get()
            ->each(function ($vacuna) use ($mascota, $dueno) {
                $vacuna->estado_dosis = Vacuna::estadoDosis($vacuna->proxima_dosis);
                $vacuna->mascota_nombre = $mascota->nombre;
                $vacuna->dueno_nombre = $dueno?->nombre;
                $vacuna->whatsapp = in_array($vacuna->estado_dosis, ['vencida', 'pronto'], true)
                    ? DuenoMascota::enlaceWhatsApp($dueno?->telefono, $this->mensajeVacuna($vacuna))
                    : null;
            });

        $edad = $mascota->fecha_nacimiento ? $this->textoEdad(Carbon::parse($mascota->fecha_nacimiento)) : null;

        return view('pacientes.show', compact('mascota', 'dueno', 'otrasMascotas', 'citas', 'notas', 'vacunas', 'edad'));
    }

    /**
     * PATCH /pacientes/{id}
     * Actualiza los datos de la mascota y el teléfono de su dueño.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $mascota = DB::table('mascota_paciente')->where('id_mascota', $id)->first();
        abort_unless($mascota, 404);

        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'especie' => ['required', 'string', 'max:255'],
            'raza' => ['nullable', 'string', 'max:255'],
            'fecha_nacimiento' => ['nullable', 'date', 'before_or_equal:today'],
            'peso' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'dueno_nombre' => ['nullable', 'string', 'max:255'],
            'dueno_apellidos' => ['nullable', 'string', 'max:255'],
            'telefono' => [
                'nullable', 'digits:10',
                Rule::unique('cliente', 'telefono')->ignore($mascota->id_cliente, 'id_cliente'),
            ],
        ], [
            'telefono.digits' => 'El teléfono debe tener 10 dígitos (solo números).',
            'telefono.unique' => 'Ese teléfono ya es de otro cliente. Búscalo en Pacientes para revisar.',
            'fecha_nacimiento.before_or_equal' => 'La fecha de nacimiento no puede ser en el futuro.',
        ]);

        DB::transaction(function () use ($id, $mascota, $data) {
            DB::table('mascota_paciente')->where('id_mascota', $id)->update([
                'nombre' => $data['nombre'],
                'especie' => $data['especie'],
                'raza' => $data['raza'] ?? null,
                'fecha_nacimiento' => $data['fecha_nacimiento'] ?? null,
                'peso' => $data['peso'] ?? null,
            ]);

            $datosCliente = [
                'nombre' => trim($data['dueno_nombre'] ?? ''),
                'apellidos' => trim($data['dueno_apellidos'] ?? ''),
                'telefono' => $data['telefono'] ?? null,
            ];

            if ($mascota->id_cliente) {
                DB::table('cliente')->where('id_cliente', $mascota->id_cliente)->update($datosCliente);
                $idsMascotas = DB::table('mascota_paciente')->where('id_cliente', $mascota->id_cliente)->pluck('id_mascota');
            } elseif ($datosCliente['nombre'] !== '') {
                $idCliente = DB::table('cliente')->insertGetId($datosCliente, 'id_cliente');
                DB::table('mascota_paciente')->where('id_mascota', $id)->update(['id_cliente' => $idCliente]);
                $idsMascotas = collect([$id]);
            } else {
                return;
            }

            // la tabla original dueno_mascota se mantiene igual que el cliente
            DB::table('dueno_mascota')->whereIn('id_mascota', $idsMascotas)->update($datosCliente);
            if (! DB::table('dueno_mascota')->where('id_mascota', $id)->exists()) {
                DB::table('dueno_mascota')->insert($datosCliente + ['id_mascota' => $id]);
            }
        });

        return redirect()->route('pacientes.show', $id)->with('success', 'Datos del paciente actualizados.');
    }

    /**
     * POST /pacientes/{id}/notas
     * Guarda el diagnóstico y tratamiento de una consulta en el expediente.
     */
    public function guardarNota(Request $request, int $id): RedirectResponse
    {
        abort_unless(DB::table('mascota_paciente')->where('id_mascota', $id)->exists(), 404);

        $data = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'peso' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'diagnostico' => ['required', 'string', 'max:2000'],
            'tratamiento' => ['nullable', 'string', 'max:2000'],
        ], [
            'diagnostico.required' => 'Escribe el diagnóstico de la consulta.',
            'fecha.before_or_equal' => 'La fecha de la consulta no puede ser en el futuro.',
        ]);

        DB::table('nota_consulta')->insert([
            'id_mascota' => $id,
            'id_veterinario' => session('veterinario_id'),
            'fecha' => $data['fecha'],
            'peso' => $data['peso'] ?? null,
            'diagnostico' => $data['diagnostico'],
            'tratamiento' => $data['tratamiento'] ?? null,
        ]);

        // el último peso registrado queda como peso actual de la mascota
        if (! empty($data['peso'])) {
            DB::table('mascota_paciente')->where('id_mascota', $id)->update(['peso' => $data['peso']]);
        }

        return redirect()->route('pacientes.show', $id)->with('success', 'Nota agregada al expediente.');
    }

    /**
     * POST /pacientes/{id}/vacunas
     * Registra una vacuna aplicada y cuándo le toca la siguiente dosis.
     */
    public function guardarVacuna(Request $request, int $id): RedirectResponse
    {
        abort_unless(DB::table('mascota_paciente')->where('id_mascota', $id)->exists(), 404);

        $data = $request->validate([
            'vacuna' => ['required', 'string', 'max:100'],
            'fecha_aplicacion' => ['required', 'date', 'before_or_equal:today'],
            'proxima_dosis' => ['nullable', 'date', 'after:fecha_aplicacion'],
        ], [
            'vacuna.required' => 'Escribe el nombre de la vacuna.',
            'fecha_aplicacion.before_or_equal' => 'La fecha en que se aplicó no puede ser en el futuro.',
            'proxima_dosis.after' => 'La siguiente dosis debe ser después de la fecha en que se aplicó.',
        ]);

        DB::table('vacuna')->insert([
            'id_mascota' => $id,
            'nombre' => $data['vacuna'],
            'fecha_aplicacion' => $data['fecha_aplicacion'],
            'proxima_dosis' => $data['proxima_dosis'] ?? null,
        ]);

        return redirect()->route('pacientes.show', $id)->with('success', 'Vacuna registrada.');
    }

    /**
     * Vacunas cuya siguiente dosis ya pasó o toca pronto.
     * De cada vacuna de una mascota solo cuenta el registro más reciente (si ya se puso el refuerzo, ya no avisa).
     */
    private function vacunasPendientes(): Collection
    {
        $limite = Carbon::today()->addDays(Vacuna::DIAS_DE_AVISO)->toDateString();

        $ultimas = DB::table('vacuna')
            ->selectRaw('MAX(id_vacuna) as id_vacuna')
            ->groupBy('id_mascota', 'nombre');

        return DB::table('vacuna')
            ->joinSub($ultimas, 'ultimas', 'ultimas.id_vacuna', '=', 'vacuna.id_vacuna')
            ->join('mascota_paciente', 'mascota_paciente.id_mascota', '=', 'vacuna.id_mascota')
            ->leftJoin('cliente', 'cliente.id_cliente', '=', 'mascota_paciente.id_cliente')
            ->select(
                'vacuna.*',
                'mascota_paciente.nombre as mascota_nombre',
                'cliente.nombre as dueno_nombre',
                'cliente.telefono as dueno_telefono'
            )
            ->whereNotNull('vacuna.proxima_dosis')
            ->where('vacuna.proxima_dosis', '<=', $limite)
            ->orderBy('vacuna.proxima_dosis')
            ->get()
            ->each(fn ($vacuna) => $vacuna->estado_dosis = Vacuna::estadoDosis($vacuna->proxima_dosis));
    }

    private function mensajeVacuna(object $vacuna): string
    {
        $saludo = ! empty($vacuna->dueno_nombre) ? 'Hola '.$vacuna->dueno_nombre.', ' : 'Hola, ';
        $fecha = Carbon::parse($vacuna->proxima_dosis);
        $cuando = $fecha->isPast() && ! $fecha->isToday()
            ? 'ya le toca'
            : 'le toca el '.$fecha->translatedFormat('j \d\e F');

        return $saludo.'en Healthy Pets le recordamos que a '.$vacuna->mascota_nombre.' '.$cuando
            .' su vacuna '.$vacuna->nombre.'. ¿Le agendamos una cita?';
    }

    private function textoEdad(Carbon $nacimiento): string
    {
        $diferencia = $nacimiento->diff(Carbon::today());

        if ($diferencia->y > 0) {
            return $diferencia->y.' '.($diferencia->y === 1 ? 'año' : 'años');
        }

        return max($diferencia->m, 0).' '.($diferencia->m === 1 ? 'mes' : 'meses');
    }
}
