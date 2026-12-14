@php
  $maximoDia = max(1, collect($porDia)->max('total'));
  $maximoServicio = max(1, (int) $porServicio->max('total'));
  $maximoDoctor = max(1, (int) $porDoctor->max('total'));
  $diferencia = $total - $totalAnterior;
  $diaConMas = collect($porDia)->sortByDesc('total')->first();
  // línea guía del eje: un número redondo cerca del máximo
  $guia = $maximoDia <= 4 ? $maximoDia : (int) (ceil($maximoDia / 2) * 2);
  $guia = max($guia, $maximoDia);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reporte de {{ $mes->translatedFormat('F Y') }} - Healthy Pets</title>
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/reportes.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
  <div class="app-container">
    @include('partials.sidebar', ['activo' => 'reportes'])

    <main class="main-content">
      <header class="encabezado-pagina">
        <div>
          <h1>Reporte del mes</h1>
          <p>Cómo le fue a la clínica en {{ $mes->translatedFormat('F \d\e Y') }}.</p>
        </div>

        <!-- Cambiar de mes -->
        <form method="GET" action="{{ route('reportes') }}" class="selector-mes encabezado-acciones">
          <a href="{{ route('reportes', ['mes' => $mes->copy()->subMonth()->format('Y-m')]) }}" class="btn btn-secundario btn-icono-solo" title="Mes anterior" aria-label="Mes anterior">
            <i class="fa-solid fa-chevron-left"></i>
          </a>
          <input type="month" name="mes" value="{{ $mes->format('Y-m') }}" aria-label="Mes" onchange="this.form.submit()">
          <a href="{{ route('reportes', ['mes' => $mes->copy()->addMonth()->format('Y-m')]) }}" class="btn btn-secundario btn-icono-solo" title="Mes siguiente" aria-label="Mes siguiente">
            <i class="fa-solid fa-chevron-right"></i>
          </a>
          <button type="button" class="btn btn-secundario" onclick="window.print()"><i class="fa-solid fa-print"></i> Imprimir</button>
        </form>
      </header>

      <!-- Números principales -->
      <section class="reporte-tarjetas">
        <div class="reporte-tarjeta tarjeta destacada">
          <span class="reporte-titulo">Citas del mes</span>
          <strong class="reporte-numero">{{ $total }}</strong>
          <span class="reporte-detalle">
            @if ($totalAnterior === 0 && $total === 0)
              Sin citas este mes ni el anterior
            @elseif ($diferencia > 0)
              <i class="fa-solid fa-arrow-trend-up"></i> {{ $diferencia }} más que {{ $mes->copy()->subMonth()->translatedFormat('F') }} ({{ $totalAnterior }})
            @elseif ($diferencia < 0)
              <i class="fa-solid fa-arrow-trend-down"></i> {{ abs($diferencia) }} menos que {{ $mes->copy()->subMonth()->translatedFormat('F') }} ({{ $totalAnterior }})
            @else
              Igual que {{ $mes->copy()->subMonth()->translatedFormat('F') }} ({{ $totalAnterior }})
            @endif
          </span>
        </div>
        <div class="reporte-tarjeta tarjeta">
          <span class="reporte-titulo"><i class="fa-regular fa-circle-check"></i> Terminadas</span>
          <strong class="reporte-numero">{{ (int) ($porEstado['atendida'] ?? 0) }}</strong>
          <span class="reporte-detalle">{{ $total > 0 ? round(($porEstado['atendida'] ?? 0) * 100 / $total) : 0 }}% de las citas</span>
        </div>
        <div class="reporte-tarjeta tarjeta">
          <span class="reporte-titulo"><i class="fa-regular fa-clock"></i> En espera · en proceso</span>
          <strong class="reporte-numero">{{ (int) ($porEstado['programada'] ?? 0) }} <small>·</small> {{ (int) ($porEstado['en_proceso'] ?? 0) }}</strong>
          <span class="reporte-detalle">Todavía sin terminar</span>
        </div>
        <div class="reporte-tarjeta tarjeta">
          <span class="reporte-titulo"><i class="fa-solid fa-paw"></i> Pacientes atendidos</span>
          <strong class="reporte-numero">{{ $pacientesAtendidos }}</strong>
          <span class="reporte-detalle">{{ $notasDelMes }} notas · {{ $vacunasDelMes }} vacunas aplicadas</span>
        </div>
      </section>

      <!-- Citas por día -->
      <section class="reporte-panel tarjeta">
        <div class="panel-encabezado">
          <div>
            <h3>Citas por día</h3>
            <p>
              @if ($diaConMas && $diaConMas['total'] > 0)
                El día con más citas fue el {{ $diaConMas['fecha']->translatedFormat('l j') }} ({{ $diaConMas['total'] }}).
              @else
                No hubo citas en este mes.
              @endif
            </p>
          </div>
        </div>

        <div class="grafica-dias" role="img" aria-label="Gráfica de barras con el número de citas de cada día del mes">
          <div class="grafica-guia" style="bottom: {{ $guia > 0 ? 100 : 0 }}%"><span>{{ $guia }}</span></div>
          <div class="grafica-guia base"><span>0</span></div>
          <div class="grafica-barras">
            @foreach ($porDia as $dia)
              <div class="barra-dia"
                   tabindex="0"
                   data-detalle="{{ ucfirst($dia['fecha']->translatedFormat('D j M')) }}: {{ $dia['total'] }} {{ $dia['total'] === 1 ? 'cita' : 'citas' }}">
                <span class="barra-relleno" style="height: {{ $dia['total'] > 0 ? max(3, $dia['total'] * 100 / $guia) : 0 }}%"></span>
                <span class="barra-etiqueta">{{ $dia['fecha']->day === 1 || $dia['fecha']->day % 5 === 0 ? $dia['fecha']->day : '' }}</span>
              </div>
            @endforeach
          </div>
        </div>

        <details class="ver-tabla">
          <summary>Ver como tabla</summary>
          <table>
            <thead><tr><th>Día</th><th>Citas</th></tr></thead>
            <tbody>
              @foreach ($porDia as $dia)
                <tr><td>{{ ucfirst($dia['fecha']->translatedFormat('l j')) }}</td><td>{{ $dia['total'] }}</td></tr>
              @endforeach
            </tbody>
          </table>
        </details>
      </section>

      <div class="reporte-columnas">
        <!-- Por servicio -->
        <section class="reporte-panel tarjeta">
          <div class="panel-encabezado">
            <div>
              <h3>Servicios más pedidos</h3>
              <p>Cuántas citas hubo de cada servicio.</p>
            </div>
          </div>
          @forelse ($porServicio as $servicio)
            <div class="barra-horizontal" tabindex="0" title="{{ $servicio->nombre }}: {{ $servicio->total }} citas ({{ round($servicio->total * 100 / max(1, $total)) }}%)">
              <span class="barra-nombre">{{ $servicio->nombre }}</span>
              <span class="barra-pista"><span class="barra-relleno" style="width: {{ $servicio->total * 100 / $maximoServicio }}%"></span></span>
              <span class="barra-valor">{{ $servicio->total }}</span>
            </div>
          @empty
            <p class="panel-vacio">Sin citas en este mes.</p>
          @endforelse
        </section>

        <!-- Por doctor -->
        <section class="reporte-panel tarjeta">
          <div class="panel-encabezado">
            <div>
              <h3>Citas por doctor</h3>
              <p>Quién atendió más pacientes.</p>
            </div>
          </div>
          @forelse ($porDoctor as $doctor)
            <div class="barra-horizontal" tabindex="0" title="{{ $doctor->nombre }} {{ $doctor->apellidos }}: {{ $doctor->total }} citas ({{ round($doctor->total * 100 / max(1, $total)) }}%)">
              <span class="barra-nombre">{{ $doctor->nombre }} {{ $doctor->apellidos }}</span>
              <span class="barra-pista"><span class="barra-relleno" style="width: {{ $doctor->total * 100 / $maximoDoctor }}%"></span></span>
              <span class="barra-valor">{{ $doctor->total }}</span>
            </div>
          @empty
            <p class="panel-vacio">Sin citas en este mes.</p>
          @endforelse
        </section>
      </div>
    </main>
  </div>
</body>
</html>
