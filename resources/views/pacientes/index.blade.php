<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pacientes - Healthy Pets</title>
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/pacientes.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
  <div class="app-container">
    @include('partials.sidebar', ['activo' => 'pacientes'])

    <main class="main-content">
      <header class="encabezado-pagina">
        <div>
          <h1>Pacientes</h1>
          <p>Todas las mascotas que han venido a la clínica, con su dueño y su expediente.</p>
        </div>
        <div class="encabezado-acciones">
          <a href="{{ route('home') }}" class="btn btn-primario"><i class="fa-solid fa-plus"></i> Paciente nuevo</a>
        </div>
      </header>

      @if ($errors->any())
        <div class="alerta alerta-error">
          <i class="fa-solid fa-circle-exclamation"></i> <span>{{ $errors->first() }}</span>
        </div>
      @endif

      <!-- Totales -->
      <section class="pacientes-totales">
        <div class="total-chip"><i class="fa-solid fa-paw"></i> <b>{{ $totales['mascotas'] }}</b> mascotas</div>
        <div class="total-chip"><i class="fa-regular fa-user"></i> <b>{{ $totales['clientes'] }}</b> clientes</div>
        <div class="total-chip {{ $totales['vacunas'] > 0 ? 'chip-aviso' : '' }}">
          <i class="fa-solid fa-syringe"></i> <b>{{ $totales['vacunas'] }}</b> vacunas por aplicar
        </div>
      </section>

      <div class="pacientes-columnas">
        <section>
          <!-- Buscar -->
          <form method="GET" action="{{ route('pacientes') }}" class="barra-filtros tarjeta">
            <div class="input-icon-group filtro-buscar">
              <i class="fa-solid fa-magnifying-glass"></i>
              <input type="search" name="buscar" value="{{ $buscar }}" placeholder="Buscar por ID de cliente (HP-0001), mascota, raza, dueño o teléfono" aria-label="Buscar paciente">
            </div>
            <button type="submit" class="btn btn-primario">Buscar</button>
            @if ($buscar !== '')
              <a href="{{ route('pacientes') }}" class="btn btn-secundario">Ver todos</a>
            @endif
          </form>

          <!-- Lista de mascotas -->
          <div class="pacientes-lista">
            @forelse ($mascotas as $mascota)
              <a href="{{ route('pacientes.show', $mascota->id_mascota) }}" class="paciente-tarjeta tarjeta">
                <span class="paciente-avatar especie-{{ \Illuminate\Support\Str::slug($mascota->especie) }}">
                  <i class="fa-solid {{ strtolower($mascota->especie) === 'gato' ? 'fa-cat' : (strtolower($mascota->especie) === 'perro' ? 'fa-dog' : 'fa-paw') }}"></i>
                </span>
                <div class="paciente-datos">
                  <strong>{{ $mascota->nombre }}</strong>
                  <small>{{ ucfirst($mascota->especie) }}{{ $mascota->raza ? ' · '.$mascota->raza : '' }}</small>
                  <span class="paciente-dueno">
                    @if ($mascota->id_cliente)
                      <span class="cliente-id-chico">{{ \App\Models\Cliente::folio($mascota->id_cliente) }}</span>
                    @endif
                    <i class="fa-regular fa-user"></i>
                    {{ trim(($mascota->dueno_nombre ?? '').' '.($mascota->dueno_apellidos ?? '')) ?: 'Sin dueño registrado' }}
                    @if ($mascota->dueno_telefono)
                      · <i class="fa-solid fa-phone"></i> {{ $mascota->dueno_telefono }}
                    @endif
                  </span>
                </div>
                <div class="paciente-visitas">
                  <b>{{ (int) $mascota->total_citas }}</b>
                  <small>{{ (int) $mascota->total_citas === 1 ? 'cita' : 'citas' }}</small>
                  @if ($mascota->ultima_cita)
                    <em>Última: {{ \Carbon\Carbon::parse($mascota->ultima_cita)->format('d/m/Y') }}</em>
                  @endif
                </div>
                <i class="fa-solid fa-chevron-right paciente-flecha"></i>
              </a>
            @empty
              <div class="vacio tarjeta">
                <i class="fa-solid fa-dog"></i>
                <p>{{ $buscar !== '' ? 'Ningún paciente coincide con "'.$buscar.'".' : 'Todavía no hay pacientes. Se agregan solos al agendar una cita.' }}</p>
              </div>
            @endforelse
          </div>

          @if ($mascotas->hasPages())
            <nav class="paginacion" aria-label="Páginas">
              @if ($mascotas->onFirstPage())
                <span class="btn btn-secundario btn-chico deshabilitado"><i class="fa-solid fa-chevron-left"></i> Anterior</span>
              @else
                <a href="{{ $mascotas->previousPageUrl() }}" class="btn btn-secundario btn-chico"><i class="fa-solid fa-chevron-left"></i> Anterior</a>
              @endif
              <span>Página {{ $mascotas->currentPage() }} de {{ $mascotas->lastPage() }}</span>
              @if ($mascotas->hasMorePages())
                <a href="{{ $mascotas->nextPageUrl() }}" class="btn btn-secundario btn-chico">Siguiente <i class="fa-solid fa-chevron-right"></i></a>
              @else
                <span class="btn btn-secundario btn-chico deshabilitado">Siguiente <i class="fa-solid fa-chevron-right"></i></span>
              @endif
            </nav>
          @endif
        </section>

        <!-- Vacunas que ya tocan -->
        <aside class="panel-vacunas tarjeta">
          <div class="panel-encabezado">
            <div>
              <h3>Vacunas por aplicar</h3>
              <p>Vencidas o que tocan en los próximos {{ \App\Models\Vacuna::DIAS_DE_AVISO }} días.</p>
            </div>
            <span class="panel-icono"><i class="fa-solid fa-syringe"></i></span>
          </div>

          @forelse ($vacunasPorVencer as $vacuna)
            <div class="vacuna-fila">
              <div>
                <a href="{{ route('pacientes.show', $vacuna->id_mascota) }}"><strong>{{ $vacuna->mascota_nombre }}</strong></a>
                <small>{{ $vacuna->nombre }} · {{ \Carbon\Carbon::parse($vacuna->proxima_dosis)->format('d/m/Y') }}</small>
              </div>
              @if ($vacuna->estado_dosis === 'vencida')
                <span class="insignia insignia-rojo"><i class="fa-solid fa-circle-exclamation"></i> Vencida</span>
              @else
                <span class="insignia insignia-ambar"><i class="fa-regular fa-clock"></i> Pronto</span>
              @endif
              @if ($vacuna->whatsapp)
                <a href="{{ $vacuna->whatsapp }}" target="_blank" rel="noopener" class="btn-whatsapp-chico" title="Avisar al dueño por WhatsApp">
                  <i class="fa-brands fa-whatsapp"></i>
                </a>
              @endif
            </div>
          @empty
            <p class="panel-vacio"><i class="fa-regular fa-face-smile"></i> Todas las vacunas están al día.</p>
          @endforelse
        </aside>
      </div>
    </main>
  </div>
</body>
</html>
