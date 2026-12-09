(function () {
  const plano = document.getElementById('plano');
  const barra = document.getElementById('seleccion');
  const menuMesa = document.getElementById('acciones-mesa');
  const btnHoriz = document.getElementById('girar-horizontal');
  const btnVert = document.getElementById('girar-vertical');
  const btnToggle = document.getElementById('rotar-toggle');
  const token = document.querySelector('main[data-token]')?.dataset.token || '';

  if (!plano || !barra) return;

  let actual = null;
  let movio = false;
  const paso = 20;

  const abrir = (id) => {
    const dialog = document.getElementById(id);
    if (dialog) dialog.showModal();
  };

  function posicionarMenu(mesa) {
    if (!mesa || !menuMesa) {
      if (menuMesa) menuMesa.hidden = true;
      return;
    }

    menuMesa.hidden = false;
    const left = parseFloat(mesa.style.left) || 0;
    const top = parseFloat(mesa.style.top) || 0;

    let menuLeft = left + mesa.offsetWidth / 2 - menuMesa.offsetWidth / 2;
    let menuTop = top - menuMesa.offsetHeight - 10;

    menuLeft = Math.max(8, Math.min(menuLeft, plano.clientWidth - menuMesa.offsetWidth - 8));
    if (menuTop < 8) {
      menuTop = top + mesa.offsetHeight + 10;
    }

    menuMesa.style.left = menuLeft + 'px';
    menuMesa.style.top = menuTop + 'px';

    const esVert = mesa.dataset.orientacion === 'vertical';
    if (btnHoriz) btnHoriz.classList.toggle('activa', !esVert);
    if (btnVert) btnVert.classList.toggle('activa', esVert);
  }

  function guardarLayout(mesa) {
    const body = new URLSearchParams({
      token,
      accion: 'actualizar_layout',
      id: mesa.dataset.id,
      orientacion: mesa.dataset.orientacion || 'horizontal',
      pos_x: Math.round(parseFloat(mesa.style.left) || 0),
      pos_y: Math.round(parseFloat(mesa.style.top) || 0),
    });

    fetch('/restaurante-app/index.php?modulo=mesas', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body,
    }).catch(() => {});
  }

  function aplicarOrientacion(mesa, orientacion) {
    if (!mesa) return;
    const val = orientacion === 'vertical' ? 'vertical' : 'horizontal';
    mesa.dataset.orientacion = val;
    mesa.classList.toggle('es-vertical', val === 'vertical');
    posicionarMenu(mesa);
    guardarLayout(mesa);
  }

  function seleccionar(mesa) {
    if (actual) actual.setAttribute('aria-pressed', 'false');
    actual = mesa;
    barra.hidden = !mesa;

    if (mesa) {
      mesa.setAttribute('aria-pressed', 'true');
      const selCodigo = document.getElementById('sel-codigo');
      if (selCodigo) selCodigo.textContent = mesa.dataset.codigo;
      posicionarMenu(mesa);
    } else if (menuMesa) {
      menuMesa.hidden = true;
    }
  }

  document.querySelectorAll('.mesa').forEach((mesa) => {
    mesa.addEventListener('pointerdown', (e) => {
      if (e.button !== 0) return;
      seleccionar(mesa);
      movio = false;

      const rectPlano = plano.getBoundingClientRect();
      const rectMesa = mesa.getBoundingClientRect();
      const offsetX = e.clientX - rectMesa.left;
      const offsetY = e.clientY - rectMesa.top;

      mesa.setPointerCapture(e.pointerId);
      mesa.classList.add('arrastrando');

      const onMove = (ev) => {
        movio = true;
        let x = ev.clientX - rectPlano.left - offsetX;
        let y = ev.clientY - rectPlano.top - offsetY;

        x = Math.round(x / paso) * paso;
        y = Math.round(y / paso) * paso;

        const maxX = plano.clientWidth - mesa.offsetWidth;
        const maxY = plano.clientHeight - mesa.offsetHeight;
        x = Math.max(0, Math.min(x, Math.max(0, maxX)));
        y = Math.max(0, Math.min(y, Math.max(0, maxY)));

        mesa.style.left = x + 'px';
        mesa.style.top = y + 'px';
        posicionarMenu(mesa);
      };

      const onUp = (ev) => {
        mesa.releasePointerCapture(ev.pointerId);
        mesa.classList.remove('arrastrando');
        mesa.removeEventListener('pointermove', onMove);
        mesa.removeEventListener('pointerup', onUp);

        if (movio) {
          posicionarMenu(mesa);
          guardarLayout(mesa);
        }
      };

      mesa.addEventListener('pointermove', onMove);
      mesa.addEventListener('pointerup', onUp);
    });

    mesa.addEventListener('click', (e) => {
      if (movio) {
        e.preventDefault();
        movio = false;
      }
    });
  });

  if (btnHoriz) btnHoriz.onclick = () => aplicarOrientacion(actual, 'horizontal');
  if (btnVert) btnVert.onclick = () => aplicarOrientacion(actual, 'vertical');
  if (btnToggle) {
    btnToggle.onclick = () => {
      if (!actual) return;
      const siguiente = actual.dataset.orientacion === 'vertical' ? 'horizontal' : 'vertical';
      aplicarOrientacion(actual, siguiente);
    };
  }

  document.getElementById('quitar').onclick = () => seleccionar(null);
  document.getElementById('ver-reservas').onclick = () => actual && abrir('reservas-' + actual.dataset.id);
  document.getElementById('ver-detalle').onclick = () => actual && abrir('detalle-' + actual.dataset.id);
  document.querySelectorAll('[data-abrir]').forEach((b) => (b.onclick = () => abrir(b.dataset.abrir)));
  document.querySelectorAll('[data-cerrar]').forEach((b) => (b.onclick = () => b.closest('dialog').close()));
  if (document.querySelector('dialog[data-auto]')) abrir('form-mesa');
})();