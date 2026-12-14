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

        @if(session('success'))
            <div class="alerta alerta-exito">
                <i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="alerta alerta-error">
                <i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span>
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
                            <div class="cita-card-encabezado">
                                <span class="cita-mascota-icono"><i class="fa-solid fa-paw"></i></span>
                                <div>
                                    <h3>{{ $cita->mascota_nombre }}</h3>
                                    <small>{{ ucfirst($cita->especie) }}</small>
                                </div>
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
                                    <form action="{{ route('citas.destroy', $cita->id_cita) }}" method="POST" onsubmit="return confirm('¿Estás seguro de cancelar esta cita?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-cancelar">Cancelar</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="columna-vacia"><i class="fa-regular fa-folder-open"></i> Sin citas aquí</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    </main>
</div>
</body>
</html>
