<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Healthy Pets - Mis Citas</title>
    <link rel="stylesheet" href="{{ asset('css/global.css') }}">
    <link rel="stylesheet" href="{{ asset('css/citas.css') }}">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="app-container">
    @include('partials.sidebar', ['activo' => 'citas'])

    <!-- Contenido Principal -->
    <main class="main-content">
        <header class="encabezado-pagina">
            <div>
                <h1>Mis citas</h1>
                <p>Mueve cada cita según cómo vaya: en espera, en proceso o terminada.</p>
            </div>
            <div class="encabezado-acciones">
                <a href="{{ route('home') }}" class="btn btn-primario"><i class="fa-solid fa-plus"></i> Nueva cita</a>
            </div>
        </header>

        @if($errors->any())
            <div class="alerta alerta-error">
                <i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <!-- Buscar y filtrar -->
        <form method="GET" action="{{ route('citas') }}" class="barra-filtros tarjeta">
            <div class="input-icon-group filtro-buscar">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" name="buscar" value="{{ $filtros['buscar'] ?? '' }}" placeholder="Buscar por ID de cliente (HP-0001), mascota, dueño, teléfono o doctor" aria-label="Buscar">
            </div>
            <select name="veterinario" aria-label="Doctor">
                <option value="">Todos los doctores</option>
                @foreach($veterinarios as $veterinario)
                    <option value="{{ $veterinario->id_veterinario }}" {{ (string) ($filtros['veterinario'] ?? '') === (string) $veterinario->id_veterinario ? 'selected' : '' }}>
                        {{ $veterinario->nombre }} {{ $veterinario->apellidos }}
                    </option>
                @endforeach
            </select>
            <input type="date" name="fecha" value="{{ $filtros['fecha'] ?? '' }}" aria-label="Día">
            <button type="submit" class="btn btn-primario"><i class="fa-solid fa-filter"></i> Filtrar</button>
            @if($hayFiltros)
                <a href="{{ route('citas') }}" class="btn btn-secundario">Quitar filtros</a>
            @endif
        </form>

        @php
            // icono y botones de cada columna
            $configuracion = [
                'programada' => ['icono' => 'fa-regular fa-clock', 'mover' => ['en_proceso' => 'Pasar a consulta']],
                'en_proceso' => ['icono' => 'fa-solid fa-stethoscope', 'mover' => ['atendida' => 'Terminar', 'programada' => 'Regresar a espera']],
                'atendida' => ['icono' => 'fa-regular fa-circle-check', 'mover' => ['en_proceso' => 'Reabrir']],
            ];
        @endphp

        <!-- Tres columnas: en espera, en proceso y terminadas -->
        <div id="lista-citas" class="tablero-citas">
            @foreach($columnas as $estado => $citasColumna)
                <section class="columna-citas columna-{{ $estado }}">
                    <header class="columna-encabezado">
                        <span><i class="{{ $configuracion[$estado]['icono'] }}"></i> {{ \App\Models\Cita::ESTADOS[$estado] }}</span>
                        <span class="columna-total">{{ $citasColumna->count() }}</span>
                    </header>

                    @forelse($citasColumna as $cita)
                        <div class="cita-card">
                            <div class="cita-card-encabezado">
                                <span class="cita-mascota-icono"><i class="fa-solid fa-paw"></i></span>
                                <div>
                                    <h3><a href="{{ route('pacientes.show', $cita->id_mascota) }}" class="enlace-expediente" title="Ver expediente">{{ $cita->mascota_nombre }}</a></h3>
                                    <small>{{ ucfirst($cita->especie) }}@if($cita->dueno_nombre) · {{ $cita->dueno_nombre }} {{ $cita->dueno_apellidos }}@endif</small>
                                    @if($cita->id_cliente)
                                        <span class="cliente-id-chico">{{ \App\Models\Cliente::folio($cita->id_cliente) }}</span>
                                    @endif
                                </div>
                                <span class="cita-numero">#{{ $cita->id_cita }}</span>
                            </div>
                            <p><i class="fa-regular fa-calendar"></i> {{ \Carbon\Carbon::parse($cita->fecha_hora)->format('d/m/Y h:i A') }}</p>
                            <p><i class="fa-solid fa-notes-medical"></i> {{ $cita->nombre_servicio }}</p>
                            <p><i class="fa-solid fa-user-doctor"></i> {{ $cita->vet_nombre }} {{ $cita->vet_apellidos }}</p>

                            <div class="cita-botones">
                                @foreach($configuracion[$estado]['mover'] as $nuevoEstado => $texto)
                                    <form action="{{ route('citas.estado', $cita->id_cita) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="estado" value="{{ $nuevoEstado }}">
                                        <button type="submit" class="btn-estado btn-{{ $nuevoEstado }}">{{ $texto }}</button>
                                    </form>
                                @endforeach

                                @if($estado !== 'atendida')
                                    <form action="{{ route('citas.destroy', $cita->id_cita) }}" method="POST"
                                        data-confirmar="Se cancelará la cita de {{ $cita->mascota_nombre }} del {{ \Carbon\Carbon::parse($cita->fecha_hora)->format('d/m/Y \a \l\a\s H:i') }} y la hora quedará libre."
                                        data-confirmar-boton="Sí, cancelar cita">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-cancelar">Cancelar</button>
                                    </form>
                                @endif
                            </div>

                            <!-- Acciones extra: reprogramar, recordatorio y comprobante -->
                            <div class="cita-acciones-extra">
                                @if($estado === 'programada')
                                    <a href="{{ route('citas.reprogramar', $cita->id_cita) }}" class="accion-icono" title="Reprogramar">
                                        <i class="fa-regular fa-calendar-days"></i> Reprogramar
                                    </a>
                                    @if($cita->whatsapp)
                                        <a href="{{ $cita->whatsapp }}" target="_blank" rel="noopener" class="accion-icono accion-whatsapp" title="Mandar recordatorio por WhatsApp">
                                            <i class="fa-brands fa-whatsapp"></i> Recordar
                                        </a>
                                    @else
                                        <span class="accion-icono deshabilitada" title="El dueño no tiene teléfono registrado">
                                            <i class="fa-brands fa-whatsapp"></i> Sin teléfono
                                        </span>
                                    @endif
                                @endif
                                <a href="{{ route('citas.comprobante', $cita->id_cita) }}" target="_blank" class="accion-icono" title="Comprobante para imprimir">
                                    <i class="fa-solid fa-print"></i> Comprobante
                                </a>
                            </div>
                        </div>
                    @empty
                        <p class="columna-vacia"><i class="fa-regular fa-folder-open"></i> {{ $hayFiltros ? 'Ninguna cita coincide con la búsqueda' : 'Sin citas aquí' }}</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    </main>
</div>
</body>
</html>
