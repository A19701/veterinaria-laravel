<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reprogramar cita - Healthy Pets</title>
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/index.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
  <div class="app-container">
    @include('partials.sidebar', ['activo' => 'citas'])

    <main class="main-content">
      <div class="form-container-wrapper">
        <header class="encabezado-pagina">
          <div>
            <a href="{{ route('citas') }}" class="enlace-regresar"><i class="fa-solid fa-arrow-left"></i> Mis citas</a>
            <h1>Reprogramar cita #{{ $cita->id_cita }}</h1>
            <p>Elige el nuevo día, doctor y hora. La hora anterior quedará libre.</p>
          </div>
        </header>

        @if ($errors->any())
          <div class="alerta alerta-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>
              @foreach ($errors->all() as $mensaje)
                <p>{{ $mensaje }}</p>
              @endforeach
            </div>
          </div>
        @endif

        <div class="cita-card tarjeta">
          <!-- Cómo está ahora la cita -->
          <div class="cita-actual">
            <span class="cita-mascota-icono"><i class="fa-solid fa-paw"></i></span>
            <div>
              <strong>{{ $cita->mascota_nombre }} <small>({{ ucfirst($cita->especie) }})</small></strong>
              <span>{{ $cita->nombre_servicio }} · Dr(a). {{ $cita->vet_nombre }} {{ $cita->vet_apellidos }}</span>
            </div>
            <span class="cita-actual-fecha">
              <small>Ahora</small>
              {{ ucfirst(\Carbon\Carbon::parse($cita->fecha_hora)->translatedFormat('D j M · H:i')) }}
            </span>
          </div>

          <form action="{{ route('citas.reprogramar.guardar', $cita->id_cita) }}" method="POST" class="formulario-grid" id="form-reprogramar">
            @csrf
            @method('PATCH')

            <div class="seccion-formulario">
              <span class="seccion-numero"><i class="fa-regular fa-calendar-days"></i></span>
              <div>
                <h3>Nueva fecha y doctor</h3>
                <p>Puedes dejar el mismo doctor y solo cambiar el día o la hora.</p>
              </div>
            </div>

            @include('partials.selector-horario', [
              'formulario' => 'form-reprogramar',
              'fechaInicial' => old('fecha', \Carbon\Carbon::parse($cita->fecha_hora)->isPast() ? now()->toDateString() : \Carbon\Carbon::parse($cita->fecha_hora)->toDateString()),
              'veterinarioInicial' => old('veterinario_asignado', $cita->veterinario_asignado),
              'horaInicial' => old('hora'),
            ])

            <div class="form-actions">
              <a href="{{ route('citas') }}" class="btn btn-secundario">Regresar</a>
              <button type="submit" class="btn btn-primario btn-submit"><i class="fa-regular fa-calendar-check"></i> Guardar nuevo horario</button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>
</body>
</html>
