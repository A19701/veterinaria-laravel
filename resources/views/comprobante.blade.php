@php
  $fecha = \Carbon\Carbon::parse($cita->fecha_hora);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Comprobante cita #{{ $cita->id_cita }} - Healthy Pets</title>
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/comprobante.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="comprobante-body">
  <!-- Botones (no salen al imprimir) -->
  <div class="comprobante-barra no-imprimir">
    <a href="{{ route('citas') }}" class="btn btn-secundario"><i class="fa-solid fa-arrow-left"></i> Mis citas</a>
    <button type="button" class="btn btn-primario" onclick="window.print()">
      <i class="fa-solid fa-print"></i> Imprimir o guardar PDF
    </button>
  </div>

  <article class="comprobante tarjeta">
    <header class="comprobante-encabezado">
      <div class="comprobante-marca">
        <img src="{{ asset('logo-V.png') }}" alt="Healthy Pets" width="120" height="85">
        <div>
          <h1>Healthy Pets</h1>
          <span>Clínica Veterinaria</span>
        </div>
      </div>
      <div class="comprobante-folio">
        <small>Comprobante de cita</small>
        <strong>#{{ str_pad($cita->id_cita, 5, '0', STR_PAD_LEFT) }}</strong>
      </div>
    </header>

    <section class="comprobante-fecha">
      <i class="fa-regular fa-calendar-check"></i>
      <div>
        <strong>{{ ucfirst($fecha->translatedFormat('l j \d\e F \d\e Y')) }}</strong>
        <span>a las {{ $fecha->format('H:i') }} hrs</span>
      </div>
      <span class="insignia {{ $cita->estado === 'atendida' ? 'insignia-verde' : 'insignia-ambar' }}">
        {{ \App\Models\Cita::ESTADOS[$cita->estado] ?? ucfirst($cita->estado) }}
      </span>
    </section>

    <dl class="comprobante-datos">
      <div>
        <dt>Paciente</dt>
        <dd>{{ $cita->mascota_nombre }}</dd>
      </div>
      <div>
        <dt>Especie y raza</dt>
        <dd>{{ ucfirst($cita->especie) }}{{ $cita->raza ? ' · '.$cita->raza : '' }}</dd>
      </div>
      <div>
        <dt>ID de cliente</dt>
        <dd class="comprobante-id">{{ \App\Models\Cliente::folio($cita->id_cliente) ?? 'Sin registrar' }}</dd>
      </div>
      <div>
        <dt>Mascota (expediente)</dt>
        <dd>#{{ str_pad($cita->id_mascota, 4, '0', STR_PAD_LEFT) }}</dd>
      </div>
      <div>
        <dt>Dueño</dt>
        <dd>{{ trim(($cita->dueno_nombre ?? '').' '.($cita->dueno_apellidos ?? '')) ?: 'Sin registrar' }}</dd>
      </div>
      <div>
        <dt>Teléfono</dt>
        <dd>{{ $cita->dueno_telefono ?: 'Sin registrar' }}</dd>
      </div>
      <div>
        <dt>Servicio</dt>
        <dd>{{ $cita->nombre_servicio }}</dd>
      </div>
      <div>
        <dt>Veterinario</dt>
        <dd>Dr(a). {{ $cita->vet_nombre }} {{ $cita->vet_apellidos }}</dd>
      </div>
    </dl>

    <section class="comprobante-indicaciones">
      <h2>Indicaciones</h2>
      <ul>
        <li>Llega 10 minutos antes de tu cita.</li>
        <li>Trae la cartilla de vacunación de tu mascota.</li>
        <li>Guarda tu ID de cliente: con él te encontramos más rápido la próxima vez.</li>
        <li>Si no puedes asistir, avísanos para darle el espacio a otro paciente.</li>
      </ul>
    </section>

    <footer class="comprobante-pie">
      <span>Generado el {{ now()->format('d/m/Y H:i') }}</span>
      <span>Healthy Pets · Donde su bienestar es lo primero <i class="fa-solid fa-paw"></i></span>
    </footer>
  </article>
</body>
</html>
