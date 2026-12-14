<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Expediente de {{ $mascota->nombre }} - Healthy Pets</title>
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/pacientes.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
  @php
    $especie = strtolower($mascota->especie);
    $iconoEspecie = $especie === 'gato' ? 'fa-cat' : ($especie === 'perro' ? 'fa-dog' : 'fa-paw');
    $proximaCita = $citas->where('estado', 'programada')->sortBy('fecha_hora')->first(fn ($cita) => \Carbon\Carbon::parse($cita->fecha_hora)->isFuture());
  @endphp

  <div class="app-container">
    @include('partials.sidebar', ['activo' => 'pacientes'])

    <main class="main-content">
      <a href="{{ route('pacientes') }}" class="enlace-regresar"><i class="fa-solid fa-arrow-left"></i> Pacientes</a>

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

      <!-- Ficha de la mascota -->
      <section class="ficha tarjeta">
        <span class="ficha-avatar especie-{{ \Illuminate\Support\Str::slug($mascota->especie) }}"><i class="fa-solid {{ $iconoEspecie }}"></i></span>
        <div class="ficha-principal">
          <span class="ficha-etiqueta">Expediente #{{ str_pad($mascota->id_mascota, 4, '0', STR_PAD_LEFT) }}</span>
          <h1>{{ $mascota->nombre }}</h1>
          <div class="ficha-datos">
            <span><i class="fa-solid fa-tag"></i> {{ ucfirst($mascota->especie) }}{{ $mascota->raza ? ' · '.$mascota->raza : '' }}</span>
            <span><i class="fa-solid fa-cake-candles"></i> {{ $edad ?? 'Edad sin registrar' }}</span>
            <span><i class="fa-solid fa-weight-scale"></i> {{ $mascota->peso ? rtrim(rtrim(number_format($mascota->peso, 2), '0'), '.').' kg' : 'Peso sin registrar' }}</span>
          </div>
          <div class="ficha-dueno">
            @if ($dueno)
              <a href="{{ route('pacientes', ['buscar' => \App\Models\Cliente::folio($dueno->id_cliente)]) }}" class="cliente-id-chico" title="Ver todas las mascotas de este cliente">{{ \App\Models\Cliente::folio($dueno->id_cliente) }}</a>
            @endif
            <i class="fa-regular fa-user"></i>
            <span>
              {{ $dueno ? trim($dueno->nombre.' '.$dueno->apellidos) : 'Sin dueño registrado' }}
              @if ($dueno?->telefono)
                · <a href="tel:{{ $dueno->telefono }}">{{ $dueno->telefono }}</a>
              @endif
            </span>
          </div>
        </div>
        <div class="ficha-acciones">
          <a href="{{ route('home', ['mascota' => $mascota->id_mascota]) }}" class="btn btn-primario"><i class="fa-regular fa-calendar-plus"></i> Agendar cita</a>
          <button type="button" class="btn btn-secundario" data-abrir="editar-paciente"><i class="fa-regular fa-pen-to-square"></i> Editar datos</button>
        </div>
      </section>

      @if ($otrasMascotas->isNotEmpty())
        <!-- Otras mascotas del mismo cliente -->
        <section class="otras-mascotas">
          <span>Otras mascotas de {{ $dueno->nombre }}:</span>
          @foreach ($otrasMascotas as $otra)
            <a href="{{ route('pacientes.show', $otra->id_mascota) }}" class="otra-mascota">
              <i class="fa-solid {{ strtolower($otra->especie) === 'gato' ? 'fa-cat' : (strtolower($otra->especie) === 'perro' ? 'fa-dog' : 'fa-paw') }}"></i>
              {{ $otra->nombre }}
            </a>
          @endforeach
        </section>
      @endif

      <!-- Resumen rápido -->
      <section class="expediente-resumen">
        <div class="resumen-chip"><b>{{ $citas->count() }}</b><span>citas en total</span></div>
        <div class="resumen-chip"><b>{{ $notas->count() }}</b><span>notas del doctor</span></div>
        <div class="resumen-chip"><b>{{ $vacunas->count() }}</b><span>vacunas registradas</span></div>
        <div class="resumen-chip">
          <b>{{ $proximaCita ? \Carbon\Carbon::parse($proximaCita->fecha_hora)->format('d/m H:i') : '—' }}</b>
          <span>próxima cita</span>
        </div>
      </section>

      <div class="expediente-columnas">
        <!-- Notas del doctor -->
        <section class="expediente-seccion tarjeta">
          <div class="panel-encabezado">
            <div>
              <h3>Notas de consulta</h3>
              <p>Diagnóstico y tratamiento de cada visita.</p>
            </div>
            <button type="button" class="btn btn-primario btn-chico" data-abrir="nueva-nota"><i class="fa-solid fa-plus"></i> Nueva nota</button>
          </div>

          <form action="{{ route('pacientes.notas', $mascota->id_mascota) }}" method="POST" id="nueva-nota" class="formulario-desplegable" {{ $errors->has('diagnostico') || old('diagnostico') ? '' : 'hidden' }}>
            @csrf
            <div class="campos-dobles">
              <div class="campo">
                <label for="nota-fecha">Fecha</label>
                <input type="date" id="nota-fecha" name="fecha" value="{{ old('fecha', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
              </div>
              <div class="campo">
                <label for="nota-peso">Peso (kg) <small class="opcional">opcional</small></label>
                <input type="number" id="nota-peso" name="peso" step="0.01" min="0" max="999" value="{{ old('peso') }}" placeholder="Ej. 12.5">
              </div>
            </div>
            <div class="campo">
              <label for="nota-diagnostico">Diagnóstico</label>
              <textarea id="nota-diagnostico" name="diagnostico" rows="3" maxlength="2000" required placeholder="¿Qué encontró el doctor?">{{ old('diagnostico') }}</textarea>
            </div>
            <div class="campo">
              <label for="nota-tratamiento">Tratamiento <small class="opcional">opcional</small></label>
              <textarea id="nota-tratamiento" name="tratamiento" rows="3" maxlength="2000" placeholder="Medicamentos, dosis, cuidados en casa...">{{ old('tratamiento') }}</textarea>
            </div>
            <div class="formulario-botones">
              <button type="button" class="btn btn-secundario btn-chico" data-cerrar="nueva-nota">Cancelar</button>
              <button type="submit" class="btn btn-primario btn-chico">Guardar nota</button>
            </div>
          </form>

          <ol class="linea-tiempo">
            @forelse ($notas as $nota)
              <li class="nota">
                <span class="nota-punto"></span>
                <div class="nota-contenido">
                  <div class="nota-encabezado">
                    <strong>{{ ucfirst(\Carbon\Carbon::parse($nota->fecha)->translatedFormat('j \d\e F \d\e Y')) }}</strong>
                    @if ($nota->peso)
                      <span class="insignia"><i class="fa-solid fa-weight-scale"></i> {{ rtrim(rtrim(number_format($nota->peso, 2), '0'), '.') }} kg</span>
                    @endif
                  </div>
                  <p><b>Diagnóstico:</b> {{ $nota->diagnostico }}</p>
                  @if ($nota->tratamiento)
                    <p><b>Tratamiento:</b> {{ $nota->tratamiento }}</p>
                  @endif
                  @if ($nota->vet_nombre)
                    <small class="nota-doctor"><i class="fa-solid fa-user-doctor"></i> {{ $nota->vet_nombre }} {{ $nota->vet_apellidos }}</small>
                  @endif
                </div>
              </li>
            @empty
              <li class="panel-vacio"><i class="fa-regular fa-clipboard"></i> Aún no hay notas. Agrega la primera después de la consulta.</li>
            @endforelse
          </ol>
        </section>

        <div class="expediente-lateral">
          <!-- Vacunas -->
          <section class="expediente-seccion tarjeta">
            <div class="panel-encabezado">
              <div>
                <h3>Vacunas</h3>
                <p>Cartilla de vacunación.</p>
              </div>
              <button type="button" class="btn btn-primario btn-chico" data-abrir="nueva-vacuna"><i class="fa-solid fa-plus"></i> Registrar</button>
            </div>

            <form action="{{ route('pacientes.vacunas', $mascota->id_mascota) }}" method="POST" id="nueva-vacuna" class="formulario-desplegable" {{ $errors->hasAny(['vacuna', 'fecha_aplicacion', 'proxima_dosis']) ? '' : 'hidden' }}>
              @csrf
              <div class="campo">
                <label for="vacuna-nombre">Vacuna</label>
                <input type="text" id="vacuna-nombre" name="vacuna" list="vacunas-comunes" maxlength="100" value="{{ old('vacuna') }}" required placeholder="Ej. Rabia">
                <datalist id="vacunas-comunes">
                  <option value="Rabia">
                  <option value="Parvovirus">
                  <option value="Moquillo">
                  <option value="Séxtuple">
                  <option value="Triple felina">
                  <option value="Leucemia felina">
                  <option value="Bordetella">
                  <option value="Desparasitación">
                </datalist>
              </div>
              <div class="campos-dobles">
                <div class="campo">
                  <label for="vacuna-fecha">Se aplicó el</label>
                  <input type="date" id="vacuna-fecha" name="fecha_aplicacion" value="{{ old('fecha_aplicacion', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                </div>
                <div class="campo">
                  <label for="vacuna-proxima">Siguiente dosis</label>
                  <input type="date" id="vacuna-proxima" name="proxima_dosis" value="{{ old('proxima_dosis') }}">
                </div>
              </div>
              <div class="atajos-fecha">
                <span>Siguiente en:</span>
                <button type="button" data-meses="1">1 mes</button>
                <button type="button" data-meses="6">6 meses</button>
                <button type="button" data-meses="12">1 año</button>
              </div>
              <div class="formulario-botones">
                <button type="button" class="btn btn-secundario btn-chico" data-cerrar="nueva-vacuna">Cancelar</button>
                <button type="submit" class="btn btn-primario btn-chico">Guardar vacuna</button>
              </div>
            </form>

            @forelse ($vacunas as $vacuna)
              <div class="vacuna-fila">
                <div>
                  <strong>{{ $vacuna->nombre }}</strong>
                  <small>
                    Aplicada {{ \Carbon\Carbon::parse($vacuna->fecha_aplicacion)->format('d/m/Y') }}
                    @if ($vacuna->proxima_dosis)
                      · Siguiente {{ \Carbon\Carbon::parse($vacuna->proxima_dosis)->format('d/m/Y') }}
                    @endif
                  </small>
                </div>
                @switch ($vacuna->estado_dosis)
                  @case ('vencida')
                    <span class="insignia insignia-rojo"><i class="fa-solid fa-circle-exclamation"></i> Vencida</span>
                    @break
                  @case ('pronto')
                    <span class="insignia insignia-ambar"><i class="fa-regular fa-clock"></i> Pronto</span>
                    @break
                  @case ('al_dia')
                    <span class="insignia insignia-verde"><i class="fa-solid fa-check"></i> Al día</span>
                    @break
                  @default
                    <span class="insignia">Sin refuerzo</span>
                @endswitch
                @if ($vacuna->whatsapp)
                  <a href="{{ $vacuna->whatsapp }}" target="_blank" rel="noopener" class="btn-whatsapp-chico" title="Avisar al dueño por WhatsApp">
                    <i class="fa-brands fa-whatsapp"></i>
                  </a>
                @endif
              </div>
            @empty
              <p class="panel-vacio"><i class="fa-solid fa-syringe"></i> Sin vacunas registradas.</p>
            @endforelse
          </section>

          <!-- Historial de citas -->
          <section class="expediente-seccion tarjeta">
            <div class="panel-encabezado">
              <div>
                <h3>Historial de citas</h3>
                <p>De la más reciente a la más antigua.</p>
              </div>
            </div>

            @forelse ($citas as $cita)
              @php($fechaCita = \Carbon\Carbon::parse($cita->fecha_hora))
              <div class="historial-fila">
                <span class="historial-fecha">
                  <b>{{ $fechaCita->format('d') }}</b>
                  <small>{{ ucfirst($fechaCita->translatedFormat('M y')) }}</small>
                </span>
                <div>
                  <strong>{{ $cita->nombre_servicio }}</strong>
                  <small>{{ $fechaCita->format('H:i') }} · {{ $cita->vet_nombre }} {{ $cita->vet_apellidos }}</small>
                </div>
                <span class="insignia {{ $cita->estado === 'atendida' ? 'insignia-verde' : ($cita->estado === 'en_proceso' ? 'insignia-primario' : 'insignia-ambar') }}">
                  {{ \App\Models\Cita::ESTADOS[$cita->estado] ?? ucfirst($cita->estado) }}
                </span>
                <span class="historial-acciones">
                  @if ($cita->estado === 'programada' && $cita->whatsapp)
                    <a href="{{ $cita->whatsapp }}" target="_blank" rel="noopener" class="btn-whatsapp-chico" title="Recordatorio por WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                  @endif
                  <a href="{{ route('citas.comprobante', $cita->id_cita) }}" target="_blank" class="btn-icono" title="Comprobante"><i class="fa-solid fa-print"></i></a>
                </span>
              </div>
            @empty
              <p class="panel-vacio"><i class="fa-regular fa-calendar"></i> Sin citas todavía.</p>
            @endforelse
          </section>
        </div>
      </div>
    </main>
  </div>

  <!-- Ventana para editar los datos del paciente -->
  <div class="confirmacion" id="editar-paciente" {{ $errors->hasAny(['nombre', 'especie', 'raza', 'fecha_nacimiento', 'telefono', 'dueno_nombre', 'dueno_apellidos']) ? '' : 'hidden' }}>
    <div class="confirmacion-fondo" data-cerrar="editar-paciente"></div>
    <form action="{{ route('pacientes.update', $mascota->id_mascota) }}" method="POST" class="confirmacion-caja ventana-formulario tarjeta" role="dialog" aria-modal="true" aria-labelledby="titulo-editar">
      @csrf
      @method('PATCH')
      <h3 id="titulo-editar">Editar datos de {{ $mascota->nombre }}</h3>

      <div class="campos-dobles">
        <div class="campo">
          <label for="editar-nombre">Nombre</label>
          <input type="text" id="editar-nombre" name="nombre" value="{{ old('nombre', $mascota->nombre) }}" required maxlength="255">
        </div>
        <div class="campo">
          <label for="editar-especie">Especie</label>
          <input type="text" id="editar-especie" name="especie" list="especies" value="{{ old('especie', $mascota->especie) }}" required maxlength="255">
          <datalist id="especies"><option value="Perro"><option value="Gato"><option value="Otro"></datalist>
        </div>
        <div class="campo">
          <label for="editar-raza">Raza</label>
          <input type="text" id="editar-raza" name="raza" value="{{ old('raza', $mascota->raza) }}" maxlength="255">
        </div>
        <div class="campo">
          <label for="editar-nacimiento">Fecha de nacimiento</label>
          <input type="date" id="editar-nacimiento" name="fecha_nacimiento" value="{{ old('fecha_nacimiento', $mascota->fecha_nacimiento ? \Carbon\Carbon::parse($mascota->fecha_nacimiento)->toDateString() : '') }}" max="{{ now()->toDateString() }}">
        </div>
        <div class="campo">
          <label for="editar-peso">Peso (kg)</label>
          <input type="number" id="editar-peso" name="peso" step="0.01" min="0" max="999" value="{{ old('peso', $mascota->peso) }}">
        </div>
        <div class="campo">
          <label for="editar-telefono">Teléfono del dueño</label>
          <input type="tel" id="editar-telefono" name="telefono" inputmode="numeric" maxlength="10" pattern="[0-9]{10}" value="{{ old('telefono', $dueno?->telefono) }}" placeholder="10 dígitos">
        </div>
        <div class="campo">
          <label for="editar-dueno">Nombre del dueño</label>
          <input type="text" id="editar-dueno" name="dueno_nombre" value="{{ old('dueno_nombre', $dueno?->nombre) }}" maxlength="255">
        </div>
        <div class="campo">
          <label for="editar-apellidos">Apellidos del dueño</label>
          <input type="text" id="editar-apellidos" name="dueno_apellidos" value="{{ old('dueno_apellidos', $dueno?->apellidos) }}" maxlength="255">
        </div>
      </div>

      <div class="confirmacion-botones">
        <button type="button" class="btn btn-secundario" data-cerrar="editar-paciente">Cancelar</button>
        <button type="submit" class="btn btn-primario">Guardar cambios</button>
      </div>
    </form>
  </div>

  <script>
    // abrir y cerrar los formularios de nota, vacuna y edición
    document.querySelectorAll('[data-abrir]').forEach((boton) => {
      boton.addEventListener('click', () => {
        const destino = document.getElementById(boton.dataset.abrir);
        destino.hidden = false;
        destino.querySelector('input:not([type=hidden]), textarea')?.focus();
      });
    });

    document.querySelectorAll('[data-cerrar]').forEach((boton) => {
      boton.addEventListener('click', () => {
        document.getElementById(boton.dataset.cerrar).hidden = true;
      });
    });

    // atajos para calcular la siguiente dosis desde la fecha en que se aplicó
    const fechaAplicacion = document.getElementById('vacuna-fecha');
    const proximaDosis = document.getElementById('vacuna-proxima');
    document.querySelectorAll('[data-meses]').forEach((boton) => {
      boton.addEventListener('click', () => {
        const base = fechaAplicacion.value ? new Date(fechaAplicacion.value + 'T12:00:00') : new Date();
        base.setMonth(base.getMonth() + Number(boton.dataset.meses));
        proximaDosis.value = base.toISOString().slice(0, 10);
      });
    });
  </script>
</body>
</html>
