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
                <h3>Cliente y mascota</h3>
                <p>Busca primero al cliente por su ID, teléfono o nombre. Solo si no existe, dalo de alta.</p>
              </div>
            </div>

            <input type="hidden" name="id_cliente" id="campo-cliente">
            <input type="hidden" name="id_mascota" id="campo-mascota">

            <!-- Buscar cliente -->
            <div class="grupo-completo" id="paso-buscar">
              <div class="input-icon-group buscador-cliente">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="buscar-cliente" autocomplete="off"
                  placeholder="ID de cliente (HP-0001), teléfono, nombre del dueño o de la mascota" aria-label="Buscar cliente">
              </div>
              <div id="resultados-clientes" class="resultados-clientes" aria-live="polite"></div>
              <button type="button" class="btn btn-secundario btn-chico" id="btn-cliente-nuevo">
                <i class="fa-solid fa-user-plus"></i> Es un cliente nuevo
              </button>
            </div>

            <!-- Cliente elegido y sus mascotas -->
            <div class="grupo-completo" id="paso-cliente" hidden>
              <div class="cliente-elegido">
                <span class="cliente-id" id="cliente-folio"></span>
                <div>
                  <strong id="cliente-nombre"></strong>
                  <small id="cliente-telefono"></small>
                </div>
                <button type="button" class="btn btn-secundario btn-chico" id="btn-cambiar-cliente">Cambiar</button>
              </div>
              <p class="etiqueta-mascotas">¿Para cuál mascota es la cita?</p>
              <div id="lista-mascotas" class="lista-mascotas"></div>
            </div>

            <!-- Cliente nuevo -->
            <fieldset class="grupo-completo formulario-grid sin-borde" id="paso-nuevo-cliente" hidden disabled>
              <div class="form-group">
                <label for="dueno">Nombre del dueño</label>
                <input type="text" id="dueno" name="dueno" value="{{ old('dueno') }}" placeholder="Nombre completo" required>
              </div>
              <div class="form-group">
                <label for="telefono">Teléfono del dueño <small class="opcional">(para recordatorios)</small></label>
                <input type="tel" id="telefono" name="telefono" inputmode="numeric" maxlength="10" pattern="[0-9]{10}"
                  value="{{ old('telefono') }}" placeholder="10 dígitos">
              </div>
              <div class="grupo-completo" id="aviso-telefono" hidden></div>
            </fieldset>

            <!-- Mascota nueva (de un cliente nuevo o de uno que ya existe) -->
            <fieldset class="grupo-completo formulario-grid sin-borde" id="paso-nueva-mascota" hidden disabled>
              <div class="form-group">
                <label for="mascota">Nombre de la mascota</label>
                <input type="text" id="mascota" name="mascota" value="{{ old('mascota') }}" placeholder="Nombre" required>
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
            </fieldset>

            <div class="form-group">
              <label for="motivo">Motivo de la consulta</label>
              @include('partials.select-motivo')
            </div>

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

  <script>
    (function () {
      const urlBuscar = @json(route('clientes.buscar'));
      const clienteInicial = @json($clienteInicial);
      const mascotaInicial = @json($mascotaInicial);
      const eraClienteNuevo = @json(old('dueno') !== null && old('id_cliente') === null && old('id_mascota') === null);
      const eraMascotaNueva = @json(old('mascota') !== null);

      const campoCliente = document.getElementById('campo-cliente');
      const campoMascota = document.getElementById('campo-mascota');
      const pasoBuscar = document.getElementById('paso-buscar');
      const pasoCliente = document.getElementById('paso-cliente');
      const pasoNuevoCliente = document.getElementById('paso-nuevo-cliente');
      const pasoNuevaMascota = document.getElementById('paso-nueva-mascota');
      const buscador = document.getElementById('buscar-cliente');
      const resultados = document.getElementById('resultados-clientes');
      const listaMascotas = document.getElementById('lista-mascotas');
      const campoTelefono = document.getElementById('telefono');
      const avisoTelefono = document.getElementById('aviso-telefono');
      let clientesEncontrados = [];

      function escapar(texto) {
        const caja = document.createElement('span');
        caja.textContent = texto ?? '';
        return caja.innerHTML;
      }

      function mostrar(seccion, visible) {
        seccion.hidden = !visible;
        if (seccion.tagName === 'FIELDSET') {
          seccion.disabled = !visible;
        }
      }

      const iconos = { perro: 'fa-dog', gato: 'fa-cat' };

      // --- elegir un cliente que ya existe ---
      function elegirCliente(cliente, idMascota = null) {
        campoCliente.value = cliente.id;
        document.getElementById('cliente-folio').textContent = cliente.folio;
        document.getElementById('cliente-nombre').textContent = cliente.nombre;
        document.getElementById('cliente-telefono').textContent = cliente.telefono ? `Tel. ${cliente.telefono}` : 'Sin teléfono registrado';

        listaMascotas.innerHTML = cliente.mascotas.map((mascota) => `
          <label class="opcion-mascota">
            <input type="radio" name="opcion_mascota" value="${mascota.id}">
            <span><i class="fa-solid ${iconos[(mascota.especie || '').toLowerCase()] || 'fa-paw'}"></i>
              <strong>${escapar(mascota.nombre)}</strong>
              <small>${escapar(mascota.especie)}${mascota.raza ? ' · ' + escapar(mascota.raza) : ''}</small></span>
          </label>`).join('') + `
          <label class="opcion-mascota nueva">
            <input type="radio" name="opcion_mascota" value="nueva">
            <span><i class="fa-solid fa-plus"></i> <strong>Otra mascota</strong> <small>Agregarla a este cliente</small></span>
          </label>`;

        mostrar(pasoBuscar, false);
        mostrar(pasoNuevoCliente, false);
        mostrar(pasoCliente, true);

        const marcar = idMascota ?? (cliente.mascotas.length === 1 ? cliente.mascotas[0].id : null);
        const opcion = marcar ? listaMascotas.querySelector(`input[value="${marcar}"]`) : null;
        if (opcion) {
          opcion.checked = true;
        }
        elegirMascota(opcion ? opcion.value : null);
      }

      function elegirMascota(valor) {
        campoMascota.value = valor && valor !== 'nueva' ? valor : '';
        mostrar(pasoNuevaMascota, valor === 'nueva');
      }

      listaMascotas.addEventListener('change', (evento) => elegirMascota(evento.target.value));

      // --- buscar ---
      let pausa = null;
      buscador.addEventListener('input', () => {
        clearTimeout(pausa);
        const texto = buscador.value.trim();
        if (texto.length < 2) {
          resultados.innerHTML = '';
          return;
        }
        pausa = setTimeout(() => buscarClientes(texto), 250);
      });

      async function buscarClientes(texto) {
        try {
          const respuesta = await fetch(`${urlBuscar}?q=${encodeURIComponent(texto)}`, { headers: { 'Accept': 'application/json' } });
          clientesEncontrados = (await respuesta.json()).clientes || [];
        } catch (error) {
          clientesEncontrados = [];
        }

        if (clientesEncontrados.length === 0) {
          resultados.innerHTML = '<p class="aviso-agenda">No encontramos a ese cliente. Si es nuevo, dalo de alta abajo.</p>';
          return;
        }

        resultados.innerHTML = clientesEncontrados.map((cliente, indice) => `
          <button type="button" class="resultado-cliente" data-indice="${indice}">
            <span class="cliente-id">${cliente.folio}</span>
            <span class="resultado-datos">
              <strong>${escapar(cliente.nombre)}</strong>
              <small>${cliente.telefono ? 'Tel. ' + escapar(cliente.telefono) + ' · ' : ''}${cliente.mascotas.map((m) => escapar(m.nombre)).join(', ') || 'Sin mascotas'}</small>
            </span>
            <span class="resultado-elegir">Elegir <i class="fa-solid fa-chevron-right"></i></span>
          </button>`).join('');
      }

      resultados.addEventListener('click', (evento) => {
        const boton = evento.target.closest('.resultado-cliente');
        if (boton) {
          elegirCliente(clientesEncontrados[boton.dataset.indice]);
        }
      });

      // --- cliente nuevo ---
      function clienteNuevo() {
        campoCliente.value = '';
        campoMascota.value = '';
        mostrar(pasoBuscar, false);
        mostrar(pasoCliente, false);
        mostrar(pasoNuevoCliente, true);
        mostrar(pasoNuevaMascota, true);
        document.getElementById('dueno').focus();
      }

      document.getElementById('btn-cliente-nuevo').addEventListener('click', clienteNuevo);

      document.getElementById('btn-cambiar-cliente').addEventListener('click', () => {
        campoCliente.value = '';
        campoMascota.value = '';
        mostrar(pasoCliente, false);
        mostrar(pasoNuevaMascota, false);
        mostrar(pasoBuscar, true);
        buscador.focus();
      });

      // si el teléfono del "cliente nuevo" ya existe, se avisa para no duplicarlo
      campoTelefono.addEventListener('input', async () => {
        avisoTelefono.hidden = true;
        if (!/^[0-9]{10}$/.test(campoTelefono.value)) {
          return;
        }
        const respuesta = await fetch(`${urlBuscar}?q=${campoTelefono.value}`, { headers: { 'Accept': 'application/json' } });
        const existente = ((await respuesta.json()).clientes || []).find((cliente) => cliente.telefono === campoTelefono.value);
        if (existente) {
          avisoTelefono.innerHTML = `<div class="aviso-duplicado"><i class="fa-solid fa-circle-info"></i>
            <span>Ese teléfono ya es del cliente <b>${existente.folio}</b> · ${escapar(existente.nombre)}.</span>
            <button type="button" class="btn btn-primario btn-chico">Usar ese cliente</button></div>`;
          avisoTelefono.querySelector('button').addEventListener('click', () => elegirCliente(existente));
          avisoTelefono.hidden = false;
        }
      });

      // no dejar enviar sin cliente y mascota
      document.getElementById('form-cita').addEventListener('submit', (evento) => {
        if (!pasoBuscar.hidden) {
          evento.preventDefault();
          avisar('Busca al cliente o márcalo como cliente nuevo.', 'error');
        } else if (!pasoCliente.hidden && !listaMascotas.querySelector('input:checked')) {
          evento.preventDefault();
          avisar('Elige la mascota o agrega una nueva.', 'error');
        }
      }, true);

      // cómo arranca: con el cliente del expediente, o como estaba antes de un error
      if (clienteInicial) {
        elegirCliente(clienteInicial, eraMascotaNueva ? 'nueva' : mascotaInicial);
      } else if (eraClienteNuevo) {
        clienteNuevo();
      } else {
        buscador.focus();
      }
    })();
  </script>
</body>
</html>