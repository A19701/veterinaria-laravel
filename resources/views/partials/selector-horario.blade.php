{{--
  Selector de fecha, doctor y hora libre (lo usan "Agendar cita" y "Reprogramar").
  Recibe: $formulario (id del <form>), y opcionales $fechaInicial, $veterinarioInicial, $horaInicial.
  Los doctores que no atienden ese día o ya están llenos salen en negro.
--}}
<div class="form-group">
  <label for="fecha">Fecha</label>
  <input type="date" id="fecha" name="fecha" value="{{ $fechaInicial ?? '' }}" min="{{ now()->toDateString() }}" required>
</div>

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

<script>
  (function () {
    const urlDisponibilidad = @json(route('citas.disponibilidad'));
    const campoFecha = document.getElementById('fecha');
    const listaVeterinarios = document.getElementById('lista-veterinarios');
    const listaHoras = document.getElementById('lista-horas');

    // lo que se había elegido antes (si regresó por un error)
    let veterinarioElegido = @json($veterinarioInicial ?? null);
    let horaElegida = @json($horaInicial ?? null);
    let veterinarios = [];

    function aviso(texto) {
      return `<p class="aviso-agenda">${texto}</p>`;
    }

    function escapar(texto) {
      const caja = document.createElement('span');
      caja.textContent = texto ?? '';
      return caja.innerHTML;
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
              <strong>${escapar(vet.nombre)}</strong>
              <small>${escapar(vet.especialidad)}</small>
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
    document.getElementById(@json($formulario)).addEventListener('submit', (evento) => {
      if (!listaVeterinarios.querySelector('input:checked')) {
        evento.preventDefault();
        avisar('Elige un veterinario con horas disponibles.', 'error');
      } else if (!listaHoras.querySelector('input:checked')) {
        evento.preventDefault();
        avisar('Elige una hora disponible.', 'error');
      }
    });

    // si regresó con un error, se vuelve a cargar lo que tenía
    cargarDisponibilidad();
  })();
</script>
