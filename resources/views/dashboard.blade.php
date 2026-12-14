<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inicio - Healthy Pets</title>
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
  <!-- Iconos -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
  <div class="app-container">
    @include('partials.sidebar', ['activo' => 'inicio'])

    <!-- Contenido Principal -->
    <main class="main-content">
      <div class="inicio-panel">

        <!-- Encabezado -->
        <header class="encabezado-pagina">
          <div>
            <h1>Un gran día para cuidar{{ $usuario ? ', ' . $usuario->nombre : '' }}</h1>
            <p>Así va tu clínica hoy. Cada patita cuenta.</p>
          </div>

          <div class="encabezado-acciones">
            <span class="fecha-chip">
              <i class="fa-regular fa-calendar"></i> {{ ucfirst($ahora->translatedFormat('l, j \d\e F')) }}
            </span>
            <a href="{{ route('nuevo.usuario') }}" class="btn btn-primario">
              <i class="fa-solid fa-user-plus"></i> Agregar veterinario
            </a>
          </div>
        </header>

        <!-- Tarjetas de resumen -->
        <section class="tarjetas-resumen">
          <div class="tarjeta-resumen">
            <div>
              <span class="tarjeta-titulo">Citas de hoy</span>
              <div class="tarjeta-numero">{{ str_pad($citasHoy, 2, '0', STR_PAD_LEFT) }} <small>citas</small></div>
              <span class="tarjeta-detalle">{{ $citasPorAtender }} por atender</span>
            </div>
            <span class="tarjeta-icono icono-primario"><i class="fa-regular fa-calendar-check"></i></span>
          </div>

          <div class="tarjeta-resumen">
            <div>
              <span class="tarjeta-titulo">Citas en espera</span>
              <div class="tarjeta-numero">{{ str_pad($citasEnEspera, 2, '0', STR_PAD_LEFT) }} <small>pacientes</small></div>
              <span class="tarjeta-detalle">
                @if ($proximaCita)
                  @if (\Carbon\Carbon::parse($proximaCita->fecha_hora)->isToday())
                    Próxima cita · {{ \Carbon\Carbon::parse($proximaCita->fecha_hora)->format('H:i') }}
                  @else
                    Próxima cita · {{ \Carbon\Carbon::parse($proximaCita->fecha_hora)->format('d/m H:i') }}
                  @endif
                @else
                  Sin citas próximas
                @endif
              </span>
            </div>
            <span class="tarjeta-icono icono-ambar"><i class="fa-regular fa-clock"></i></span>
          </div>

          <div class="tarjeta-resumen">
            <div>
              <span class="tarjeta-titulo">Doctores de hoy</span>
              <div class="tarjeta-numero">{{ str_pad(count($doctores), 2, '0', STR_PAD_LEFT) }} <small>doctores</small></div>
              <span class="tarjeta-detalle">Atienden este {{ $ahora->translatedFormat('l') }}</span>
            </div>
            <span class="tarjeta-icono icono-indigo"><i class="fa-solid fa-user-doctor"></i></span>
          </div>
        </section>

        <!-- Banner de bienvenida -->
        <section class="tarjeta-bienvenida">
          <div class="bienvenida-texto">
            <span class="bienvenida-frase">Hecho con amor, para ellos</span>
            <h2>¡Bienvenido a Healthy Pets!</h2>
            <p>Pequeñas patitas, grandes cuidados.<br>Todo lo que necesitas para hacer su día mejor.</p>
          </div>
          <div class="bienvenida-imagen">
            <i class="fa-solid fa-paw huella huella-1"></i>
            <i class="fa-solid fa-paw huella huella-2"></i>
            <i class="fa-solid fa-paw huella huella-3"></i>

            <!-- Si se guarda una foto en public/img/bienvenida.png se muestra esa, si no el logo -->
            <div class="marco-logo">
              @if (file_exists(public_path('img/bienvenida.png')))
                <img src="{{ asset('img/bienvenida.png') }}" alt="Mascotas Healthy Pets">
              @else
                <img src="{{ asset('logo-V.png') }}" alt="Logo Healthy Pets" width="312" height="220">
              @endif
            </div>
          </div>
        </section>

        <div class="inicio-columnas">
        <!-- Doctores de hoy -->
        <section class="doctores-hoy">
          <div class="doctores-encabezado">
            <div>
              <h3>Doctores de hoy</h3>
              <p>Un gran equipo, un mismo corazón.</p>
            </div>
            <span class="tarjeta-icono icono-primario chico"><i class="fa-solid fa-stethoscope"></i></span>
          </div>

          <div class="doctores-lista">
            @forelse ($doctores as $doctor)
              <div class="doctor-tarjeta">
                <div class="doctor-datos" tabindex="0">
                  <span class="doctor-iniciales">{{ mb_substr($doctor->nombre, 0, 1) }}{{ mb_substr($doctor->apellidos, 0, 1) }}</span>
                  <div class="doctor-nombre">
                    <strong>{{ $doctor->nombre }} {{ $doctor->apellidos }}</strong>
                    <span>{{ $doctor->especialidad }}</span>
                  </div>
                  <div class="doctor-turno">
                    @if ($doctor->en_turno)
                      <span class="en-turno">● En turno</span>
                    @else
                      <span class="fuera-turno">● Fuera de turno</span>
                    @endif
                    <small>{{ substr($doctor->hora_entrada, 0, 5) }} – {{ substr($doctor->hora_salida, 0, 5) }}</small>
                  </div>

                  <!-- Recuadro flotante con la semana del doctor (sale al pasar el cursor) -->
                  <div class="doctor-semana">
                    <div class="semana-titulo">
                      <strong>Semana de {{ $doctor->nombre }}</strong>
                      <span class="semana-leyenda">
                        <i class="punto libre"></i> Libre
                        <i class="punto ocupada"></i> Ocupada
                        <i class="punto pasada"></i> Ya pasó
                      </span>
                    </div>
                    <div class="semana-dias">
                      @foreach ($doctor->semana as $dia)
                        <div class="semana-dia {{ $dia['fecha']->isToday() ? 'hoy' : '' }}">
                          <span class="semana-dia-nombre">
                            {{ ucfirst($dia['fecha']->translatedFormat('D')) }}
                            <small>{{ $dia['fecha']->format('d/m') }}</small>
                          </span>
                          @if ($dia['trabaja'])
                            @foreach ($dia['horas'] as $hora)
                              <span class="semana-hora {{ $hora['libre'] ? 'libre' : ($hora['motivo'] === 'Ocupada' ? 'ocupada' : 'pasada') }}">{{ $hora['hora'] }}</span>
                            @endforeach
                          @else
                            <span class="semana-no-atiende">No atiende</span>
                          @endif
                        </div>
                      @endforeach
                    </div>
                  </div>
                </div>

                <div class="doctor-resumen">
                  <span><b>{{ $doctor->citas->count() }}</b> citas hoy</span>
                  <span><b>{{ $doctor->pendientes }}</b> pendientes</span>
                  <span><b>{{ $doctor->horas_libres }}</b> horas libres</span>
                </div>

                <!-- Citas de hoy del doctor -->
                @if ($doctor->citas->isNotEmpty())
                  <ul class="doctor-citas">
                    @foreach ($doctor->citas as $cita)
                      <li class="doctor-cita estado-{{ $cita->estado }}">
                        <b>{{ \Carbon\Carbon::parse($cita->fecha_hora)->format('H:i') }}</b>
                        <span>{{ $cita->mascota_nombre }} · {{ $cita->nombre_servicio }}</span>
                        <small>{{ \App\Models\Cita::ESTADOS[$cita->estado] ?? ucfirst($cita->estado) }}</small>
                      </li>
                    @endforeach
                  </ul>
                @else
                  <div class="doctor-siguiente">
                    <i class="fa-regular fa-face-smile"></i>
                    <span>Agenda libre por ahora</span>
                  </div>
                @endif
              </div>
            @empty
              <p class="sin-doctores">Hoy ({{ $ahora->translatedFormat('l') }}) no atiende ningún doctor.</p>
            @endforelse
          </div>
        </section>

        <!-- Citas en espera (las que todavía no se atienden) -->
        <section class="doctores-hoy citas-espera">
          <div class="doctores-encabezado">
            <div>
              <h3>Citas en espera</h3>
              <p>Pacientes que todavía no pasan a consulta.</p>
            </div>
            <a href="{{ route('citas') }}" class="ver-todas">Ver mis citas <i class="fa-solid fa-arrow-right"></i></a>
          </div>

          @forelse ($citasPendientes as $cita)
            @php($fechaCita = \Carbon\Carbon::parse($cita->fecha_hora))
            <div class="espera-fila">
              <span class="espera-hora">
                <b>{{ $fechaCita->format('H:i') }}</b>
                <small>{{ $fechaCita->isToday() ? 'Hoy' : ucfirst($fechaCita->translatedFormat('D j M')) }}</small>
              </span>
              <span class="espera-datos">
                <strong>{{ $cita->mascota_nombre }} ({{ $cita->especie }})</strong>
                <small>{{ $cita->nombre_servicio }} · {{ $cita->vet_nombre }} {{ $cita->vet_apellidos }}</small>
              </span>
              @if ($fechaCita->isPast())
                <span class="espera-aviso retrasada">Ya es su hora</span>
              @endif
            </div>
          @empty
            <p class="sin-doctores">No hay citas en espera.</p>
          @endforelse
        </section>
        </div>

        <!-- Pie -->
        <footer class="inicio-pie">
          <span><b>Healthy Pets</b> · Donde su bienestar es lo primero.</span>
          <span>Cada cuidado hace la diferencia <i class="fa-regular fa-heart"></i></span>
        </footer>

      </div>
    </main>
  </div>

</body>
</html>
