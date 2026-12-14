<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Agendar Cita - Healthy Pets</title>
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/index.css') }}">

  <!-- Iconos -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
  <div class="app-container">
    @include('partials.sidebar', ['activo' => 'agendar'])

    <!-- Contenido Principal -->
    <main class="main-content">

      <div class="form-container-wrapper">
        <header class="encabezado-pagina">
          <div>
            <h1>Agendar cita</h1>
            <p>Completa los datos para registrar una nueva cita.</p>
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
          <form action="{{ route('citas.store') }}" method="POST" class="formulario-grid" id="form-cita">
            @csrf

            <div class="seccion-formulario">
              <span class="seccion-numero">1</span>
              <div>
                <h3>Paciente</h3>
                <p>{{ $mascotaRegistrada ? 'Paciente que ya está registrado en la clínica.' : 'Datos del dueño y de la mascota.' }}</p>
              </div>
            </div>

            @if ($mascotaRegistrada)
              {{-- paciente que ya vino antes: no se vuelve a capturar --}}
              <input type="hidden" name="id_mascota" value="{{ $mascotaRegistrada->id_mascota }}">
              <div class="paciente-registrado grupo-completo">
                <span class="cita-mascota-icono"><i class="fa-solid fa-paw"></i></span>
                <div>
                  <strong>{{ $mascotaRegistrada->nombre }}</strong>
                  <small>{{ ucfirst($mascotaRegistrada->especie) }}{{ $mascotaRegistrada->raza ? ' · '.$mascotaRegistrada->raza : '' }}
                    @if ($mascotaRegistrada->dueno_nombre) · Dueño: {{ $mascotaRegistrada->dueno_nombre }} {{ $mascotaRegistrada->dueno_apellidos }} @endif
                  </small>
                </div>
                <a href="{{ route('home') }}" class="btn btn-secundario btn-chico">Otro paciente</a>
              </div>
              <div class="form-group">
                <label for="motivo">Motivo de la consulta</label>
                @include('partials.select-motivo')
              </div>
              <div class="form-group">
                <label for="telefono">Teléfono del dueño <small class="opcional">(para recordatorios)</small></label>
                <input type="tel" id="telefono" name="telefono" inputmode="numeric" maxlength="10" pattern="[0-9]{10}"
                  value="{{ old('telefono', $mascotaRegistrada->dueno_telefono) }}" placeholder="10 dígitos">
              </div>
            @else
              <div class="form-group">
                <label for="dueno">Nombre del dueño</label>
                <input type="text" id="dueno" name="dueno" value="{{ old('dueno') }}" placeholder="Nombre completo" required>
              </div>
              <div class="form-group">
                <label for="telefono">Teléfono del dueño <small class="opcional">(para recordatorios)</small></label>
                <input type="tel" id="telefono" name="telefono" inputmode="numeric" maxlength="10" pattern="[0-9]{10}"
                  value="{{ old('telefono') }}" placeholder="10 dígitos">
              </div>
              <div class="form-group">
                <label for="mascota">Nombre de la mascota</label>
                <input type="text" id="mascota" name="mascota" value="{{ old('mascota') }}" placeholder="Nombre" required>
              </div>
              <div class="form-group">
                <label for="motivo">Motivo de la consulta</label>
                @include('partials.select-motivo')
              </div>
              <div class="form-group">
                <label for="especie">Especie</label>
                <select id="especie" name="especie" required>
                  <option value="" disabled {{ old('especie') ? '' : 'selected' }}>Selecciona la especie</option>
                  <option value="perro" {{ old('especie') == 'perro' ? 'selected' : '' }}>Perro</option>
                  <option value="gato" {{ old('especie') == 'gato' ? 'selected' : '' }}>Gato</option>
                  <option value="otro" {{ old('especie') == 'otro' ? 'selected' : '' }}>Otro</option>
                </select>
              </div>
              <div class="form-group">
                <label for="raza">Raza</label>
                <select id="raza" name="raza" required>
                  <option value="" disabled {{ old('raza') ? '' : 'selected' }}>Selecciona la raza</option>
                  <option value="Golden Retriever" {{ old('raza') == 'Golden Retriever' ? 'selected' : '' }}>Golden Retriever</option>
                  <option value="Mestizo" {{ old('raza') == 'Mestizo' ? 'selected' : '' }}>Mestizo</option>
                  <option value="Siamés" {{ old('raza') == 'Siamés' ? 'selected' : '' }}>Siamés</option>
                  <option value="Otra" {{ old('raza') == 'Otra' ? 'selected' : '' }}>Otra</option>
                </select>
              </div>
              <p class="aviso-registrado grupo-completo">
                <i class="fa-solid fa-circle-info"></i>
                ¿La mascota ya vino antes? Búscala en <a href="{{ route('pacientes') }}">Pacientes</a> y agenda desde su expediente para no capturarla otra vez.
              </p>
            @endif

            <div class="seccion-formulario">
              <span class="seccion-numero">2</span>
              <div>
                <h3>Fecha y doctor</h3>
                <p>Elige el día, el veterinario y una hora libre.</p>
              </div>
            </div>

            @include('partials.selector-horario', [
              'formulario' => 'form-cita',
              'fechaInicial' => old('fecha'),
              'veterinarioInicial' => old('veterinario_asignado'),
              'horaInicial' => old('hora'),
            ])

            <div class="form-actions">
              <a href="{{ route('dashboard') }}" class="btn btn-secundario">Cancelar</a>
              <button type="submit" class="btn btn-primario btn-submit"><i class="fa-regular fa-calendar-check"></i> Agendar cita</button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>

</body>
</html>