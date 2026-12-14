@php
  // días en que abre la clínica: los que atiende al menos un doctor
  $diasAbierto = $doctores->flatMap(fn ($doctor) => explode(',', $doctor->dias_trabajo))
      ->map(fn ($dia) => (int) $dia)->unique()->sort()->values();
  $entrada = $doctores->min('hora_entrada');
  $salida = $doctores->max('hora_salida');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Healthy Pets - Clínica Veterinaria</title>
  <meta name="description" content="Healthy Pets, clínica veterinaria: consultas, vacunación, urgencias y seguimiento de tu mascota.">
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/bienvenida.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bienvenida-body">

  <!-- Barra de arriba -->
  <header class="publico-nav">
    <a href="{{ route('bienvenida') }}" class="sidebar-logo publico-logo">
      <span class="paw-icon-top"><i class="fa-solid fa-paw"></i></span>
      <div>
        <h2>Healthy Pets</h2>
        <span>Clínica Veterinaria</span>
      </div>
    </a>
    <nav class="publico-enlaces">
      <a href="#servicios">Servicios</a>
      <a href="#doctores">Doctores</a>
      <a href="#horario">Horario</a>
    </nav>
    <a href="{{ route('login') }}" class="btn btn-primario"><i class="fa-solid fa-arrow-right-to-bracket"></i> Iniciar sesión</a>
  </header>

  <!-- Portada -->
  <section class="portada">
    <i class="fa-solid fa-paw huella huella-1"></i>
    <i class="fa-solid fa-paw huella huella-2"></i>
    <div class="portada-texto">
      <span class="portada-etiqueta"><i class="fa-solid fa-heart"></i> Hecho con amor, para ellos</span>
      <h1>Cuidamos a quien más <span>quieres</span></h1>
      <p>Consultas, vacunas, urgencias y el expediente completo de tu mascota, con doctores que la conocen por su nombre.</p>
      <div class="portada-botones">
        <a href="{{ route('login') }}" class="btn btn-primario btn-grande">Entrar al sistema</a>
        <a href="#doctores" class="btn btn-secundario btn-grande">Conoce a los doctores</a>
      </div>
      <ul class="portada-datos">
        <li><b>{{ $doctores->count() }}</b> doctores</li>
        <li><b>{{ $diasAbierto->count() }}</b> días a la semana</li>
        <li><b>{{ \App\Models\Cita::MINUTOS_POR_CITA }} min</b> por consulta</li>
      </ul>
    </div>
    <div class="portada-imagen">
      <div class="marco-logo">
        <img src="{{ asset('logo-V.png') }}" alt="Logo de Healthy Pets" width="312" height="220">
      </div>
    </div>
  </section>

  <!-- Servicios -->
  <section class="publico-seccion" id="servicios">
    <div class="seccion-titulo">
      <span>Servicios</span>
      <h2>Todo lo que tu mascota necesita</h2>
    </div>
    <div class="servicios-grid">
      @foreach ([
        ['fa-stethoscope', 'Consulta general', 'Revisión completa, diagnóstico y tratamiento para perros, gatos y más.'],
        ['fa-syringe', 'Vacunación', 'Cartilla al día y aviso cuando le toca su siguiente dosis.'],
        ['fa-truck-medical', 'Urgencias', 'Atención prioritaria cuando tu mascota más lo necesita.'],
        ['fa-scissors', 'Cirugía', 'Procedimientos con especialistas en cirugía veterinaria.'],
        ['fa-cat', 'Medicina felina', 'Cuidado especial para los gatos, a su ritmo y sin estrés.'],
        ['fa-folder-open', 'Expediente digital', 'Historial de consultas, notas del doctor y vacunas en un solo lugar.'],
      ] as [$icono, $titulo, $texto])
        <article class="servicio tarjeta">
          <span class="servicio-icono"><i class="fa-solid {{ $icono }}"></i></span>
          <h3>{{ $titulo }}</h3>
          <p>{{ $texto }}</p>
        </article>
      @endforeach
    </div>
  </section>

  <!-- Doctores -->
  <section class="publico-seccion fondo-suave" id="doctores">
    <div class="seccion-titulo">
      <span>Nuestro equipo</span>
      <h2>Un gran equipo, un mismo corazón</h2>
    </div>
    <div class="doctores-grid">
      @forelse ($doctores as $doctor)
        <article class="doctor-publico tarjeta">
          <span class="doctor-iniciales-grande">{{ mb_substr($doctor->nombre, 0, 1) }}{{ mb_substr($doctor->apellidos, 0, 1) }}</span>
          <h3>Dr(a). {{ $doctor->nombre }} {{ $doctor->apellidos }}</h3>
          <p class="doctor-especialidad">{{ $doctor->especialidad }}</p>
          <div class="doctor-dias">
            @foreach (\App\Models\Veterinario::DIAS as $numero => $nombreDia)
              <span class="{{ $doctor->dias->contains($nombreDia) ? 'activo' : '' }}" title="{{ $nombreDia }}">{{ mb_substr($nombreDia, 0, 1) }}</span>
            @endforeach
          </div>
          <small><i class="fa-regular fa-clock"></i> {{ substr($doctor->hora_entrada, 0, 5) }} – {{ substr($doctor->hora_salida, 0, 5) }}</small>
        </article>
      @empty
        <p class="sin-doctores">Pronto presentaremos a nuestro equipo.</p>
      @endforelse
    </div>
  </section>

  <!-- Cómo funciona -->
  <section class="publico-seccion">
    <div class="seccion-titulo">
      <span>Así de fácil</span>
      <h2>¿Cómo agendar una cita?</h2>
    </div>
    <ol class="pasos">
      <li class="tarjeta"><b>1</b><h3>Llámanos o visítanos</h3><p>Te pedimos el nombre de tu mascota y un teléfono para avisarte.</p></li>
      <li class="tarjeta"><b>2</b><h3>Elige día y doctor</h3><p>Vemos juntos las horas libres de cada doctor al momento.</p></li>
      <li class="tarjeta"><b>3</b><h3>Recibe tu recordatorio</h3><p>Te mandamos la confirmación por WhatsApp y tu comprobante.</p></li>
    </ol>
  </section>

  <!-- Horario -->
  <footer class="publico-pie" id="horario">
    <div>
      <div class="sidebar-logo publico-logo">
        <span class="paw-icon-top"><i class="fa-solid fa-paw"></i></span>
        <div>
          <h2>Healthy Pets</h2>
          <span>Donde su bienestar es lo primero</span>
        </div>
      </div>
    </div>
    <div>
      <h3><i class="fa-regular fa-clock"></i> Horario</h3>
      @if ($diasAbierto->isNotEmpty())
        <p>{{ $diasAbierto->map(fn ($dia) => \App\Models\Veterinario::DIAS[$dia])->implode(', ') }}</p>
        <p>{{ substr($entrada, 0, 5) }} – {{ substr($salida, 0, 5) }} hrs</p>
      @else
        <p>Horario por confirmar</p>
      @endif
    </div>
    <div>
      <h3><i class="fa-solid fa-user-lock"></i> Personal de la clínica</h3>
      <p><a href="{{ route('login') }}">Iniciar sesión</a> · <a href="{{ route('nuevo.usuario') }}">Registrarse</a></p>
    </div>
  </footer>
</body>
</html>
