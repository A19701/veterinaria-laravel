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
    <!-- Barra Lateral -->
    <aside class="sidebar">
        <div class="sidebar-logo">
        <div class="paw-icon-top"><i class="fa-solid fa-paw"></i></div>
            <div>
                <h1>Healthy Pets</h1>
                <span>Clínica Veterinaria</span>
            </div>
        </div>

       <nav class="sidebar-nav">
    <!-- Botón Inicio (Casita) -> Redirige al Inicio -->
    <a href="{{ route('dashboard') }}" class="nav-item">
        <i class="fa-solid fa-house"></i> <span>Inicio</span>
    </a>

    <!-- Botón Agendar cita (Calendario) -> Redirige al index -->
    <a href="{{ route('home') }}" class="nav-item">
        <i class="fa-regular fa-calendar-days"></i> <span>Agendar cita</span>
    </a>

    <!-- Botón Mis citas -> Redirige a la vista de citas -->
    <a href="{{ route('citas') }}" class="nav-item active">
        <i class="fa-solid fa-list-check"></i> <span>Mis citas</span>
    </a>

    <!-- Botón Agenda -> Se mantiene en la agenda -->
    <a href="{{ route('agenda') }}" class="nav-item">
        <i class="fa-solid fa-calendar-week"></i> <span>Agenda</span>
    </a>

      </nav>
    </aside>

    <!-- Contenido Principal -->
    <main class="main-content">
        <header class="top-header">
            <div class="user-profile"><span>👤 Usuario</span></div>
        </header>

        <div class="form-container-wrapper" style="padding: 40px;">
        <h2>Mis Citas Registradas</h2>
        <p>Mueve cada cita según cómo vaya: en espera, en proceso o terminada.</p>

        @if(session('success'))
            <div style="background: #e6f4ea; color: #137333; padding: 12px; border-radius: 8px; margin-top: 12px;">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div style="background: #fdecea; color: #b3261e; padding: 12px; border-radius: 8px; margin-top: 12px;">
                {{ $errors->first() }}
            </div>
        @endif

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
                            <h3>{{ $cita->mascota_nombre }} <small>({{ $cita->especie }})</small></h3>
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
                                    <form action="{{ route('citas.destroy', $cita->id_cita) }}" method="POST" onsubmit="return confirm('¿Estás seguro de cancelar esta cita?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-cancelar">Cancelar</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="columna-vacia">Sin citas aquí.</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    </div>
    </main>
</div>
</body>
</html>

