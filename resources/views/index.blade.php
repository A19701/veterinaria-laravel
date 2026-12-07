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
    <!-- Barra Lateral -->
    <aside class="sidebar">
      <div class="sidebar-logo">
        <div class="paw-icon-top"><i class="fa-solid fa-paw"></i></div>
        <div>
          <h2>Healthy Pets</h2>
          <span>Clínica Veterinaria</span>
        </div>
      </div>
      <nav class="sidebar-nav">
  
    <!-- Botón Inicio (Casita) -> Redirige al Inicio -->
    <a href="{{ route('dashboard') }}" class="nav-item">
        <i class="fa-solid fa-house"></i> <span>Inicio</span>
    </a>

    <!-- Botón Agendar cita (Calendario) -> Redirige al index -->
    <a href="{{ route('home') }}" class="nav-item active">
        <i class="fa-regular fa-calendar-days"></i> <span>Agendar cita</span>
    </a>

    <!-- Botón Mis citas -> Redirige a la vista de citas -->
    <a href="{{ route('citas') }}" class="nav-item">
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
        <a href="{{ route('nuevo.usuario') }}" class="btn-agregar-usuario">
            <i class="fa-solid fa-user-plus"></i> Agregar usuario
        </a>
    </header>

      <div class="form-container-wrapper">
        <div class="form-header">
          <h2>Agendar tu Cita</h2>
          <p>Completa los datos para registrar una nueva cita</p>
        </div>

        @if ($errors->any())
          <div class="alerta-error">
            @foreach ($errors->all() as $mensaje)
              <p><i class="fa-solid fa-circle-exclamation"></i> {{ $mensaje }}</p>
            @endforeach
          </div>
        @endif

        <div class="cita-card">
          <form action="{{ route('citas.store') }}" method="POST" class="formulario-grid" id="form-cita">
            @csrf

            <div class="form-group">
              <label for="dueno">Nombre del dueño</label>
              <input type="text" id="dueno" name="dueno" value="{{ old('dueno') }}" placeholder="Nombre completo" required>
            </div>
            <div class="form-group">
              <label for="motivo">Motivo de la consulta</label>
              <select id="motivo" name="motivo" required>
                <option value="" disabled {{ old('motivo') ? '' : 'selected' }}>Selecciona el motivo</option>
                <option value="urgencia" {{ old('motivo') == 'urgencia' ? 'selected' : '' }}>Urgencia</option>
                <option value="general" {{ old('motivo') == 'general' ? 'selected' : '' }}>General</option>
                <option value="vacunacion" {{ old('motivo') == 'vacunacion' ? 'selected' : '' }}>Vacunación</option>
              </select>
            </div>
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
            <div class="form-group">
              <label for="fecha">Fecha</label>
              <input type="date" id="fecha" name="fecha" value="{{ old('fecha') }}" min="{{ now()->toDateString() }}" required>
            </div>

            <!-- Doctores de esa fecha: los que no atienden o ya están llenos salen en negro -->
            <div class="form-group grupo-completo">
              <label>Veterinario</label>
              <div id="lista-veterinarios" class="lista-veterinarios">
                <p class="aviso-agenda">Primero elige una fecha para ver los doctores disponibles.</p>
              </div>
            </div>

            <!-- Horas del doctor (cada {{ \App\Models\Cita::MINUTOS_POR_CITA }} minutos) -->
            <div class="form-group grupo-completo">
              <label>Hora</label>
              <div id="lista-horas" class="lista-horas">
                <p class="aviso-agenda">Elige un veterinario para ver sus horas.</p>
              </div>
              <span class="leyenda-horas">
                <i class="cuadro libre"></i> Disponible
                <i class="cuadro ocupada"></i> Ocupada
                <i class="cuadro pasada"></i> Ya pasó
              </span>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn-submit">Agendar Cita</button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>

  <script>
    const urlDisponibilidad = @json(route('citas.disponibilidad'));
    const campoFecha = document.getElementById('fecha');
    const listaVeterinarios = document.getElementById('lista-veterinarios');
    const listaHoras = document.getElementById('lista-horas');

    // lo que se había elegido antes (si regresó por un error)
    let veterinarioElegido = @json(old('veterinario_asignado'));
    let horaElegida = @json(old('hora'));
    let veterinarios = [];

    function aviso(texto) {
      return `<p class="aviso-agenda">${texto}</p>`;
    }

    // pide al servidor los doctores y sus horas de la fecha elegida
    async function cargarDisponibilidad() {
      if (!campoFecha.value) {
        return;
      }

      listaVeterinarios.innerHTML = aviso('Cargando doctores...');
      listaHoras.innerHTML = aviso('Elige un veterinario para ver sus horas.');

      try {
        const respuesta = await fetch(`${urlDisponibilidad}?fecha=${campoFecha.value}`, {
          headers: { 'Accept': 'application/json' }
        });
        const datos = await respuesta.json();
        veterinarios = datos.veterinarios || [];
        pintarVeterinarios();
      } catch (error) {
        listaVeterinarios.innerHTML = aviso('No se pudo cargar la disponibilidad. Intenta de nuevo.');
      }
    }

    function pintarVeterinarios() {
      if (veterinarios.length === 0) {
        listaVeterinarios.innerHTML = aviso('Aún no hay doctores con horario registrado.');
        return;
      }

      listaVeterinarios.innerHTML = veterinarios.map((vet) => {
        const bloqueado = !vet.trabaja || vet.lleno;
        let detalle = `${vet.horario} · ${vet.libres} horas libres`;
        if (!vet.trabaja) {
          detalle = 'No atiende este día';
        } else if (vet.lleno) {
          detalle = 'Sin horas disponibles';
        }

        return `
          <label class="opcion-veterinario ${bloqueado ? 'saturado' : ''}">
            <input type="radio" name="veterinario_asignado" value="${vet.id}"
              ${bloqueado ? 'disabled' : ''} ${String(vet.id) === String(veterinarioElegido) && !bloqueado ? 'checked' : ''}>
            <span class="opcion-contenido">
              <strong>${vet.nombre}</strong>
              <small>${vet.especialidad ?? ''}</small>
              <em>${detalle}</em>
            </span>
          </label>`;
      }).join('');

      const marcado = listaVeterinarios.querySelector('input:checked');
      if (marcado) {
        pintarHoras(marcado.value);
      }
    }

    function pintarHoras(idVeterinario) {
      const vet = veterinarios.find((v) => String(v.id) === String(idVeterinario));
      if (!vet) {
        return;
      }

      listaHoras.innerHTML = vet.horas.map((hora) => {
        const clase = hora.libre ? 'libre' : (hora.motivo === 'Ocupada' ? 'ocupada' : 'pasada');
        return `
          <label class="opcion-hora ${clase}" title="${hora.motivo ?? 'Disponible'}">
            <input type="radio" name="hora" value="${hora.hora}" required
              ${hora.libre ? '' : 'disabled'} ${hora.libre && hora.hora === horaElegida ? 'checked' : ''}>
            <span>${hora.hora}</span>
          </label>`;
      }).join('');
    }

    campoFecha.addEventListener('change', () => {
      veterinarioElegido = null;
      horaElegida = null;
      cargarDisponibilidad();
    });

    listaVeterinarios.addEventListener('change', (evento) => {
      if (evento.target.name === 'veterinario_asignado') {
        veterinarioElegido = evento.target.value;
        horaElegida = null;
        pintarHoras(evento.target.value);
      }
    });

    // no dejar enviar sin doctor ni hora
    document.getElementById('form-cita').addEventListener('submit', (evento) => {
      if (!listaVeterinarios.querySelector('input:checked')) {
        evento.preventDefault();
        alert('Elige un veterinario con horas disponibles.');
      } else if (!listaHoras.querySelector('input:checked')) {
        evento.preventDefault();
        alert('Elige una hora disponible.');
      }
    });

    // si regresó con un error, se vuelve a cargar lo que tenía
    cargarDisponibilidad();
  </script>
</body>
</html>