<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReporteController extends Controller
{
    /**
     * GET /reportes?mes=2026-12
     * Resumen del mes: citas por estado, por servicio, por doctor y por día.
     */
    public function index(Request $request): View
    {
        $request->validate([
            'mes' => ['nullable', 'date_format:Y-m'],
        ]);

        $mes = $request->filled('mes')
            ? Carbon::createFromFormat('Y-m', $request->mes)->startOfMonth()
            : Carbon::today()->startOfMonth();

        $inicio = $mes->copy()->startOfMonth();
        $fin = $mes->copy()->endOfMonth();
        $rango = [$inicio->toDateTimeString(), $fin->toDateTimeString()];

        $citasDelMes = fn () => DB::table('citas')
            ->whereBetween('citas.fecha_hora', $rango)
            ->where('citas.estado', '!=', 'cancelada');

        $total = $citasDelMes()->count();

        $porEstado = $citasDelMes()
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $porServicio = $citasDelMes()
            ->join('servicio', 'citas.servicio', '=', 'servicio.id_servicio')
            ->selectRaw('servicio.nombre_servicio as nombre, COUNT(*) as total')
            ->groupBy('servicio.nombre_servicio')
            ->orderByDesc('total')
            ->get();

        $porDoctor = $citasDelMes()
            ->join('veterinario', 'citas.veterinario_asignado', '=', 'veterinario.id_veterinario')
            ->selectRaw('veterinario.nombre, veterinario.apellidos, COUNT(*) as total')
            ->groupBy('veterinario.id_veterinario', 'veterinario.nombre', 'veterinario.apellidos')
            ->orderByDesc('total')
            ->get();

        // citas de cada día del mes (los días sin citas salen en 0)
        $conteoPorDia = $citasDelMes()
            ->pluck('fecha_hora')
            ->countBy(fn ($fechaHora) => Carbon::parse($fechaHora)->day);

        $porDia = [];
        for ($dia = $inicio->copy(); $dia->lte($fin); $dia->addDay()) {
            $porDia[] = ['fecha' => $dia->copy(), 'total' => (int) ($conteoPorDia[$dia->day] ?? 0)];
        }

        // mes anterior para comparar
        $mesAnterior = $mes->copy()->subMonth();
        $totalAnterior = DB::table('citas')
            ->whereBetween('fecha_hora', [$mesAnterior->copy()->startOfMonth()->toDateTimeString(), $mesAnterior->copy()->endOfMonth()->toDateTimeString()])
            ->where('estado', '!=', 'cancelada')
            ->count();

        $pacientesAtendidos = $citasDelMes()->distinct()->count('paciente');

        $notasDelMes = DB::table('nota_consulta')
            ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
            ->count();

        $vacunasDelMes = DB::table('vacuna')
            ->whereBetween('fecha_aplicacion', [$inicio->toDateString(), $fin->toDateString()])
            ->count();

        return view('reportes', compact(
            'mes', 'total', 'porEstado', 'porServicio', 'porDoctor', 'porDia',
            'totalAnterior', 'pacientesAtendidos', 'notasDelMes', 'vacunasDelMes'
        ));
    }
}
