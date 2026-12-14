{{--
  Avisos flotantes (toasts) y ventanita de confirmación con el estilo de la app.
  - Los mensajes de session('success') salen solos arriba a la derecha y se van después de unos segundos.
  - Un formulario con data-confirmar="¿Seguro...?" pregunta antes de enviarse (data-confirmar-boton cambia el texto del botón).
  - Desde JavaScript se puede llamar avisar('texto', 'error') para mostrar un aviso.
--}}
<div id="avisos" class="avisos" aria-live="polite"></div>

<div id="confirmacion" class="confirmacion" hidden>
  <div class="confirmacion-fondo" data-cerrar-confirmacion></div>
  <div class="confirmacion-caja tarjeta" role="dialog" aria-modal="true" aria-labelledby="confirmacion-titulo">
    <span class="confirmacion-icono"><i class="fa-solid fa-triangle-exclamation"></i></span>
    <h3 id="confirmacion-titulo">¿Estás seguro?</h3>
    <p id="confirmacion-texto"></p>
    <div class="confirmacion-botones">
      <button type="button" class="btn btn-secundario" data-cerrar-confirmacion>No, regresar</button>
      <button type="button" class="btn btn-peligro" id="confirmacion-aceptar">Sí, continuar</button>
    </div>
  </div>
</div>

<script>
  (function () {
    const contenedor = document.getElementById('avisos');
    const iconos = { exito: 'fa-circle-check', error: 'fa-circle-exclamation', info: 'fa-circle-info' };

    window.avisar = function (texto, tipo = 'exito') {
      const aviso = document.createElement('div');
      aviso.className = `aviso aviso-${tipo}`;
      aviso.setAttribute('role', tipo === 'error' ? 'alert' : 'status');
      aviso.innerHTML = `<i class="fa-solid ${iconos[tipo] || iconos.info}"></i><span></span>
        <button type="button" class="aviso-cerrar" title="Cerrar"><i class="fa-solid fa-xmark"></i></button>`;
      aviso.querySelector('span').textContent = texto;

      const quitar = () => {
        aviso.classList.add('saliendo');
        setTimeout(() => aviso.remove(), 250);
      };
      aviso.querySelector('.aviso-cerrar').addEventListener('click', quitar);
      contenedor.appendChild(aviso);
      setTimeout(quitar, tipo === 'error' ? 7000 : 4500);
    };

    // ventanita de confirmación
    const modal = document.getElementById('confirmacion');
    const textoModal = document.getElementById('confirmacion-texto');
    const botonAceptar = document.getElementById('confirmacion-aceptar');
    let formularioPendiente = null;

    const cerrar = () => {
      modal.hidden = true;
      formularioPendiente = null;
    };

    document.addEventListener('submit', (evento) => {
      const formulario = evento.target;
      if (!formulario.dataset.confirmar || formulario.dataset.confirmado) {
        return;
      }
      evento.preventDefault();
      formularioPendiente = formulario;
      textoModal.textContent = formulario.dataset.confirmar;
      botonAceptar.textContent = formulario.dataset.confirmarBoton || 'Sí, continuar';
      modal.hidden = false;
      botonAceptar.focus();
    });

    botonAceptar.addEventListener('click', () => {
      if (formularioPendiente) {
        formularioPendiente.dataset.confirmado = '1';
        formularioPendiente.submit();
      }
    });

    modal.querySelectorAll('[data-cerrar-confirmacion]').forEach((boton) => boton.addEventListener('click', cerrar));
    document.addEventListener('keydown', (evento) => {
      if (evento.key === 'Escape' && !modal.hidden) {
        cerrar();
      }
    });

    @if (session('success'))
      avisar(@json(session('success')), 'exito');
    @endif
  })();
</script>
