<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\DuenoMascota;
use App\Models\Veterinario;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CitaController extends Controller
{
    /**
     * Motivos del formulario de agendar => nombre del servicio que se guarda.
     */
    private const MOTIVOS = [
        'urgencia' => 'Urgencia',
        'general' => 'Consulta general',
        'vacunacion' => 'Vacunación',
    ];

    // GET /api/citas (soporta filtros por query params: ?estado=...&veterinario_asignado=...)
    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'estado' => 'sometimes|string|max:50',
            'veterinario_asignado' => 'sometimes|integer',
            'paciente' => 'sometimes|integer',
        ]);

        // Retorno temprano con 400 si el filtro tiene formato inválido
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Parámetros de filtro inválidos',
                'detalles' => $validator->errors(),
            ], 400);
        }

        $query = Cita::with(['veterinario', 'mascota', 'servicioInfo']);

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('veterinario_asignado')) {
            $query->where('veterinario_asignado', $request->veterinario_asignado);
        }

        if ($request->filled('paciente')) {
            $query->where('paciente', $request->paciente);
        }

        return response()->json($query->get(), 200);
    }

    /**
     * GET /index (formulario de agendar). Con ?mascota=ID se agenda para una mascota que ya vino antes.
     */
    public function create(Request $request): View
    {
        $mascotaRegistrada = null;

        if ($request->filled('mascota')) {
            $mascotaRegistrada = DB::table('mascota_paciente')
                ->leftJoin('dueno_mascota', 'dueno_mascota.id_mascota', '=', 'mascota_paciente.id_mascota')
                ->select(
                    'mascota_paciente.*',
                    'dueno_mascota.nombre as dueno_nombre',
                    'dueno_mascota.apellidos as dueno_apellidos',
                    'dueno_mascota.telefono as dueno_telefono'
                )
                ->where('mascota_paciente.id_mascota', $request->integer('mascota'))
                ->orderBy('dueno_mascota.id_dueno')
                ->first();
        }

        return view('index', compact('mascotaRegistrada'));
    }

    /**
     * GET /citas/disponibilidad?fecha=2026-12-07
     * Regresa los doctores con sus horas de ese día para el formulario de agendar.
     */
    public function disponibilidad(Request $request): JsonResponse
    {
        $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d'],
        ]);

        $fecha = Carbon::parse($request->fecha)->startOfDay();

        // solo doctores (los que tienen días de trabajo), no las cuentas de empleados
        $veterinarios = DB::table('veterinario')
            ->whereNotNull('dias_trabajo')
            ->where('dias_trabajo', '!=', '')
            ->orderBy('nombre', 'asc')
            ->get()
            ->map(function ($veterinario) use ($fecha) {
                $horas = Veterinario::horasDelDia($veterinario, $fecha);
                $trabaja = Veterinario::trabajaEl($veterinario, $fecha);
                $libres = collect($horas)->where('libre', true)->count();

                return [
                    'id' => $veterinario->id_veterinario,
                    'nombre' => $veterinario->nombre.' '.$veterinario->apellidos,
                    'especialidad' => $veterinario->especialidad,
                    'trabaja' => $trabaja,
                    'lleno' => $trabaja && $libres === 0,
                    'libres' => $libres,
                    'horario' => $trabaja
                        ? substr($veterinario->hora_entrada, 0, 5).' – '.substr($veterinario->hora_salida, 0, 5)
                        : null,
                    'horas' => $horas,
                ];
            });

        return response()->json([
            'fecha' => $fecha->toDateString(),
            'veterinarios' => $veterinarios,
        ]);
    }

    /**
     * GET /mis-citas?buscar=...&veterinario=ID&fecha=2026-12-07
     * Tablero de citas; se puede buscar por mascota, dueño o doctor y filtrar por doctor y día.
     */
    public function mostrarCitas(Request $request): View
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'veterinario' => ['nullable', 'integer'],
            'fecha' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $consulta = Cita::consultaDetallada()->where('citas.estado', '!=', 'cancelada');

        if (! empty($filtros['buscar'])) {
            $texto = '%'.mb_strtolower(trim($filtros['buscar'])).'%';
            $consulta->where(function ($busqueda) use ($texto) {
                foreach (['mascota_paciente.nombre', 'dueno_mascota.nombre', 'dueno_mascota.apellidos', 'veterinario.nombre', 'veterinario.apellidos'] as $columna) {
                    $busqueda->orWhereRaw('LOWER('.$columna.') LIKE ?', [$texto]);
                }
            });
        }

        if (! empty($filtros['veterinario'])) {
            $consulta->where('citas.veterinario_asignado', $filtros['veterinario']);
        }

        if (! empty($filtros['fecha'])) {
            $consulta->whereDate('citas.fecha_hora', $filtros['fecha']);
        }

        $citas = $consulta->orderBy('citas.fecha_hora', 'asc')->get()
            ->each(function ($cita) {
                $cita->whatsapp = DuenoMascota::enlaceWhatsApp($cita->dueno_telefono, Cita::mensajeRecordatorio($cita));
            });

        // tres columnas: en espera, en proceso y terminadas
        $columnas = [
            'programada' => $citas->filter(fn ($cita) => ! in_array($cita->estado, ['en_proceso', 'atendida'], true)),
            'en_proceso' => $citas->where('estado', 'en_proceso'),
            'atendida' => $citas->where('estado', 'atendida')->sortByDesc('fecha_hora'),
        ];

        $veterinarios = DB::table('veterinario')
            ->whereNotNull('dias_trabajo')
            ->where('dias_trabajo', '!=', '')
            ->orderBy('nombre')
            ->get(['id_veterinario', 'nombre', 'apellidos']);

        $hayFiltros = ! empty(array_filter($filtros));

        return view('citas', compact('columnas', 'veterinarios', 'filtros', 'hayFiltros'));
    }

    /**
     * GET /citas/{id}/reprogramar
     * Formulario para mover una cita en espera a otro día, hora o doctor.
     */
    public function reprogramar(int $id): View|RedirectResponse
    {
        $cita = Cita::consultaDetallada()->where('citas.id_cita', $id)->first();

        if (! $cita) {
            return redirect()->route('citas')->withErrors(['estado' => 'La cita ya no existe.']);
        }

        if ($cita->estado !== 'programada') {
            return redirect()->route('citas')->withErrors(['estado' => 'Solo se pueden reprogramar las citas en espera.']);
        }

        return view('reprogramar', compact('cita'));
    }

    /**
     * PATCH /citas/{id}/reprogramar
     * Cambia la fecha, hora o doctor de la cita, solo si el doctor tiene libre ese espacio.
     */
    public function guardarReprogramacion(Request $request, int $id): RedirectResponse
    {
        $cita = Cita::find($id);

        if (! $cita) {
            return redirect()->route('citas')->withErrors(['estado' => 'La cita ya no existe.']);
        }

        if ($cita->estado !== 'programada') {
            return redirect()->route('citas')->withErrors(['estado' => 'Solo se pueden reprogramar las citas en espera.']);
        }

        $data = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'veterinario_asignado' => ['required', 'integer', 'exists:veterinario,id_veterinario'],
            'hora' => ['required', 'date_format:H:i'],
        ], [
            'fecha.after_or_equal' => 'No se puede mover a una fecha que ya pasó.',
            'veterinario_asignado.required' => 'Elige un veterinario.',
            'hora.required' => 'Elige una hora.',
        ]);

        $nuevaFechaHora = $data['fecha'].' '.$data['hora'].':00';

        if ($nuevaFechaHora === Carbon::parse($cita->fecha_hora)->format('Y-m-d H:i:s')
            && (int) $data['veterinario_asignado'] === (int) $cita->veterinario_asignado) {
            return back()->withErrors(['hora' => 'Elige un día, hora o doctor diferente al que ya tiene.'])->withInput();
        }

        $error = $this->revisarDisponibilidad($data['veterinario_asignado'], $data['fecha'], $data['hora']);
        if ($error) {
            return back()->withErrors($error)->withInput();
        }

        DB::transaction(function () use ($cita, $data, $nuevaFechaHora) {
            $cita->update([
                'fecha_hora' => $nuevaFechaHora,
                'veterinario_asignado' => $data['veterinario_asignado'],
            ]);

            DB::table('horario')
                ->where('id_cita', $cita->id_cita)
                ->update(['id_veterinario' => $data['veterinario_asignado']]);
        });

        return redirect()
            ->route('citas')
            ->with('success', 'La cita #'.$cita->id_cita.' se movió al '.Carbon::parse($nuevaFechaHora)->format('d/m/Y').' a las '.$data['hora'].'.');
    }

    /**
     * GET /citas/{id}/comprobante
     * Hoja de la cita lista para imprimir o guardar como PDF desde el navegador.
     */
    public function comprobante(int $id): View|RedirectResponse
    {
        $cita = Cita::consultaDetallada()->where('citas.id_cita', $id)->first();

        if (! $cita) {
            return redirect()->route('citas')->withErrors(['estado' => 'La cita ya no existe.']);
        }

        return view('comprobante', compact('cita'));
    }

    /**
     * PATCH /citas/{id}/estado
     * Mueve la cita a "en espera", "en proceso" o "terminada".
     */
    public function cambiarEstado(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'estado' => ['required', Rule::in(['programada', 'en_proceso', 'atendida'])],
        ]);

        $actualizada = DB::table('citas')
            ->where('id_cita', $id)
            ->update(['estado' => $data['estado']]);

        if (! $actualizada && ! DB::table('citas')->where('id_cita', $id)->exists()) {
            return back()->withErrors(['estado' => 'La cita ya no existe.']);
        }

        return back()->with('success', 'La cita #'.$id.' ahora está "'.Cita::ESTADOS[$data['estado']].'".');
    }

    /**
     * POST /citas (formulario de "Agendar cita")
     * Registra la mascota, su dueño y la cita, solo si el doctor tiene libre esa hora.
     */
    public function agendar(Request $request): RedirectResponse
    {
        // si viene id_mascota es un paciente que ya vino antes y no se vuelve a capturar
        $data = $request->validate([
            'id_mascota' => ['nullable', 'integer', 'exists:mascota_paciente,id_mascota'],
            'dueno' => ['required_without:id_mascota', 'nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'digits:10'],
            'motivo' => ['required', Rule::in(array_keys(self::MOTIVOS))],
            'mascota' => ['required_without:id_mascota', 'nullable', 'string', 'max:255'],
            'especie' => ['required_without:id_mascota', 'nullable', Rule::in(['perro', 'gato', 'otro'])],
            'raza' => ['required_without:id_mascota', 'nullable', 'string', 'max:255'],
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'veterinario_asignado' => ['required', 'integer', 'exists:veterinario,id_veterinario'],
            'hora' => ['required', 'date_format:H:i'],
        ], [
            'fecha.after_or_equal' => 'No se puede agendar en una fecha que ya pasó.',
            'veterinario_asignado.required' => 'Elige un veterinario.',
            'hora.required' => 'Elige una hora.',
            'telefono.digits' => 'El teléfono debe tener 10 dígitos (solo números).',
            '*.required_without' => 'Completa los datos del paciente.',
        ]);

        $error = $this->revisarDisponibilidad($data['veterinario_asignado'], $data['fecha'], $data['hora']);
        if ($error) {
            return back()->withErrors($error)->withInput();
        }

        // en insertGetId se indica la llave (id_mascota, id_servicio) porque PostgreSQL busca "id" por default
        $cita = DB::transaction(function () use ($data) {
            if (! empty($data['id_mascota'])) {
                $idMascota = (int) $data['id_mascota'];

                // si ahora sí dio teléfono, se le guarda al dueño
                if (! empty($data['telefono'])) {
                    DB::table('dueno_mascota')->where('id_mascota', $idMascota)->update(['telefono' => $data['telefono']]);
                }
            } else {
                $idMascota = DB::table('mascota_paciente')->insertGetId([
                    'nombre' => $data['mascota'],
                    'especie' => ucfirst($data['especie']),
                    'raza' => $data['raza'],
                ], 'id_mascota');

                $nombreDueno = explode(' ', trim($data['dueno']), 2);
                DB::table('dueno_mascota')->insert([
                    'nombre' => $nombreDueno[0],
                    'apellidos' => $nombreDueno[1] ?? '',
                    'telefono' => $data['telefono'] ?? null,
                    'id_mascota' => $idMascota,
                ]);
            }

            $servicio = DB::table('servicio')->where('nombre_servicio', self::MOTIVOS[$data['motivo']])->first();
            $idServicio = $servicio
                ? $servicio->id_servicio
                : DB::table('servicio')->insertGetId([
                    'nombre_servicio' => self::MOTIVOS[$data['motivo']],
                    'duracion_estimada' => Cita::MINUTOS_POR_CITA,
                ], 'id_servicio');

            $cita = Cita::create([
                'fecha_hora' => $data['fecha'].' '.$data['hora'].':00',
                'veterinario_asignado' => $data['veterinario_asignado'],
                'paciente' => $idMascota,
                'servicio' => $idServicio,
                'estado' => 'programada',
            ]);

            DB::table('horario')->insert([
                'id_veterinario' => $data['veterinario_asignado'],
                'id_cita' => $cita->id_cita,
            ]);

            return $cita;
        });

        return redirect()
            ->route('citaex')
            ->with('cita_creada', 'Cita #'.$cita->id_cita.' registrada correctamente.')
            ->with('id_cita', $cita->id_cita);
    }

    /**
     * Revisa que el doctor atienda ese día, a esa hora, y que nadie más la haya tomado.
     *
     * @return array<string, string>|null el error para mostrar en el formulario, o null si está libre
     */
    private function revisarDisponibilidad(int $idVeterinario, string $fecha, string $hora): ?array
    {
        $veterinario = DB::table('veterinario')->where('id_veterinario', $idVeterinario)->first();
        $dia = Carbon::parse($fecha)->startOfDay();

        if (! $veterinario || ! Veterinario::trabajaEl($veterinario, $dia)) {
            return ['veterinario_asignado' => 'Ese veterinario no atiende ese día.'];
        }

        $espacio = collect(Veterinario::horasDelDia($veterinario, $dia))->firstWhere('hora', $hora);

        if (! $espacio) {
            return ['hora' => 'El veterinario no atiende a esa hora.'];
        }

        if (! $espacio['libre']) {
            return ['hora' => $espacio['motivo'] === 'Ocupada'
                ? 'Esa hora ya la tomó otra cita, elige otra.'
                : 'Esa hora ya pasó, elige otra.'];
        }

        return null;
    }

    // GET /api/citas/resumen
    public function resumen()
    {
        $total = Cita::count();
        $porEstado = Cita::selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->get();

        return response()->json([
            'total_citas' => $total,
            'citas_por_estado' => $porEstado,
        ], 200);
    }

    // GET /api/citas/{id}
    public function show($id)
    {
        // Retorno temprano con 400 si el ID no es numérico
        if (! is_numeric($id)) {
            return response()->json(['error' => 'El ID debe ser numérico'], 400);
        }

        $cita = Cita::with(['veterinario', 'mascota', 'servicioInfo'])->find($id);

        if (! $cita) {
            return response()->json(['error' => 'Cita no encontrada'], 404);
        }

        return response()->json($cita, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'fecha' => ['required', 'date'],
            'hora' => ['required', 'string'],
            'veterinario_asignado' => ['required', 'integer', 'exists:veterinario,id_veterinario'],
            'paciente' => ['required', 'integer', 'exists:mascota_paciente,id_mascota'],
            'servicio' => ['required', 'integer', 'exists:servicio,id_servicio'],
            'estado' => ['nullable', 'string', 'max:50'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput();
        }

        $data = $validator->validated();
        $horaFormateada = strlen($data['hora']) === 5 ? $data['hora'].':00' : $data['hora'];

        // no se deja agendar si el doctor no atiende o ya tiene ocupada esa hora
        $error = $this->revisarDisponibilidad($data['veterinario_asignado'], $data['fecha'], substr($horaFormateada, 0, 5));
        if ($error) {
            return back()
                ->withErrors($error)
                ->withInput();
        }

        $cita = Cita::create([
            'fecha_hora' => $data['fecha'].' '.$horaFormateada,
            'veterinario_asignado' => $data['veterinario_asignado'],
            'paciente' => $data['paciente'],
            'servicio' => $data['servicio'],
            'estado' => $data['estado'] ?? 'programada',
        ]);

        return redirect()
            ->route('citaex')
            ->with('cita_creada', 'Cita #'.$cita->id_cita.' registrada correctamente.');
    }

    // PUT /api/citas/{id}
    public function update(Request $request, $id)
    {
        if (! is_numeric($id)) {
            return response()->json(['error' => 'El ID debe ser numérico'], 400);
        }

        $cita = Cita::find($id);

        if (! $cita) {
            return response()->json(['error' => 'Cita no encontrada'], 404);
        }

        $validator = Validator::make($request->all(), [
            'fecha_hora' => 'sometimes|date',
            'veterinario_asignado' => 'sometimes|exists:veterinario,id_veterinario',
            'paciente' => 'sometimes|exists:mascota_paciente,id_mascota',
            'servicio' => 'sometimes|exists:servicio,id_servicio',
            'estado' => 'sometimes|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Datos de actualización inválidos',
                'detalles' => $validator->errors(),
            ], 400);
        }

        $cita->update($validator->validated());

        return response()->json($cita, 200);
    }

    // DELETE /api/citas/{id} -> Devuelve el elemento eliminado
    // DELETE /citas/{id} (botón "Cancelar" de Mis citas) -> regresa a la página con un mensaje
    public function destroy(Request $request, $id)
    {
        if (! is_numeric($id)) {
            return response()->json(['error' => 'El ID debe ser numérico'], 400);
        }

        $cita = Cita::find($id);

        if (! $cita) {
            if (! $request->expectsJson()) {
                return back()->withErrors(['estado' => 'La cita ya no existe.']);
            }

            return response()->json(['error' => 'Cita no encontrada'], 404);
        }

        // primero se quita del horario del doctor (tiene llave foránea a la cita)
        DB::table('horario')->where('id_cita', $cita->id_cita)->delete();
        $cita->delete();

        if (! $request->expectsJson()) {
            return back()->with('success', 'La cita #'.$cita->id_cita.' fue cancelada.');
        }

        return response()->json($cita, 200);
    }
}
