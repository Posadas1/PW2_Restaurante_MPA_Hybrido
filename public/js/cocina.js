(() => {
  const appEl = document.getElementById('appCocina');
  if (!appEl) return;

  const API_BASE = appEl.dataset.apiBase || '/restaurante-app/app/controllers/CocinaController.php';
  const gridEl = document.getElementById('cocinaGrid');
  const toastEl = document.getElementById('toastCocina');
  const btnRefrescar = document.getElementById('btnRefrescarCocina');

  let comandas = [];
  let filtroActual = 'todos';

  function refrescarIconos() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }

  function mostrarAviso(texto) {
    if (!toastEl) return;
    toastEl.textContent = texto;
    toastEl.style.display = 'block';
    clearTimeout(toastEl._timer);
    toastEl._timer = setTimeout(() => {
      toastEl.style.display = 'none';
    }, 4000);
  }

  function parsearNotas(notas) {
    let cliente = 'Cliente';
    let tipoServicio = 'dine_in';
    let otrasNotas = [];

    if (!notas) {
      return { cliente, tipoServicio, otrasNotas };
    }

    const partes = String(notas).split('|').map((p) => p.trim()).filter(Boolean);
    for (const parte of partes) {
      const lower = parte.toLowerCase();
      if (lower.startsWith('cliente:')) {
        cliente = parte.slice(8).trim() || cliente;
      } else if (lower.startsWith('servicio:')) {
        const srv = parte.slice(9).trim().toLowerCase();
        if (srv.includes('take')) tipoServicio = 'take_away';
      } else {
        otrasNotas.push(parte);
      }
    }

    return { cliente, tipoServicio, otrasNotas };
  }

  function etiquetaEstadoPedido(estado) {
    const st = String(estado || '').toLowerCase();
    if (st === 'listo') return { texto: 'Lista para servir', clase: 'kds-estado-listo' };
    if (st === 'en_cocina') return { texto: 'En preparación', clase: 'kds-estado-cocina' };
    return { texto: 'Nueva comanda', clase: 'kds-estado-abierto' };
  }

  function actualizarContadores() {
    const elTodos = document.getElementById('kdsCountTodos');
    const elCocina = document.getElementById('kdsCountCocina');
    const elAbierto = document.getElementById('kdsCountAbierto');
    const elListo = document.getElementById('kdsCountListo');

    if (elTodos) elTodos.textContent = comandas.length;
    if (elCocina) elCocina.textContent = comandas.filter((c) => String(c.ESTADO).toLowerCase() === 'en_cocina').length;
    if (elAbierto) elAbierto.textContent = comandas.filter((c) => String(c.ESTADO).toLowerCase() === 'abierto').length;
    if (elListo) elListo.textContent = comandas.filter((c) => String(c.ESTADO).toLowerCase() === 'listo').length;
  }

  async function cargarComandas() {
    try {
      const resp = await fetch(`${API_BASE}?action=listar&estado=${encodeURIComponent(filtroActual)}`);
      const data = await resp.json();
      if (resp.ok && data && data.ok && Array.isArray(data.comandas)) {
        comandas = data.comandas;
      } else {
        comandas = [];
        mostrarAviso(data?.mensaje || 'No se pudieron cargar las comandas de cocina.');
      }
    } catch (err) {
      comandas = [];
      mostrarAviso('Error de conexión con el servidor de cocina.');
    }

    actualizarContadores();
    renderComandas();
  }

  function renderComandas() {
    if (!gridEl) return;

    if (comandas.length === 0) {
      gridEl.innerHTML = `
        <div class="kds-empty">
          <i data-lucide="chef-hat"></i>
          <div>No hay comandas pendientes en este filtro.</div>
        </div>
      `;
      refrescarIconos();
      return;
    }

    gridEl.innerHTML = comandas.map((cmd) => {
      const idPedido = Number(cmd.ID_PEDIDO);
      const meta = parsearNotas(cmd.NOTAS_GENERALES);
      const stInfo = etiquetaEstadoPedido(cmd.ESTADO);
      const mesaLabel = meta.tipoServicio === 'take_away'
        ? 'LLEVAR'
        : (cmd.NUMERO_MESA ? `Mesa ${cmd.NUMERO_MESA}` : `Mesa #${cmd.ID_MESA}`);
      const items = Array.isArray(cmd.items) ? cmd.items : [];

      return `
        <article class="kds-card" data-pedido-id="${idPedido}">
          <div class="kds-card-top">
            <div>
              <span class="kds-order-code">ORD-${idPedido}</span>
              <span class="kds-mesa-pill">${mesaLabel}</span>
            </div>
            <span class="kds-status-pill ${stInfo.clase}">${stInfo.texto}</span>
          </div>

          <div class="kds-meta">
            <span><strong>Cliente:</strong> ${meta.cliente}</span>
            <span><strong>Mesero:</strong> ${cmd.NOMBRE_MESERO || 'Mesero'}</span>
            <span><strong>Hora:</strong> ${cmd.CREADO_EN || ''}</span>
          </div>

          ${meta.otrasNotas.length > 0 ? `
            <div class="kds-general-note">${meta.otrasNotas.join(' • ')}</div>
          ` : ''}

          <ul class="kds-items-list">
            ${items.map((it) => {
              const stItem = String(it.ESTADO_COCINA || 'pendiente').toLowerCase();
              const esListo = stItem === 'listo' || stItem === 'servido';
              return `
                <li class="kds-item-row ${esListo ? 'is-ready' : ''}">
                  <div class="kds-item-main">
                    <span class="kds-item-qty">${Number(it.CANTIDAD)}x</span>
                    <div>
                      <div class="kds-item-name">${it.NOMBRE_PLATILLO || `Platillo #${it.ID_PLATILLO}`}</div>
                      ${it.OBSERVACIONES ? `<div class="kds-item-note">Nota: ${it.OBSERVACIONES}</div>` : ''}
                    </div>
                  </div>
                  <div class="kds-item-actions">
                    <select class="kds-item-select" data-detalle-id="${Number(it.ID_DETALLE)}">
                      <option value="pendiente" ${stItem === 'pendiente' ? 'selected' : ''}>Pendiente</option>
                      <option value="en_preparacion" ${stItem === 'en_preparacion' ? 'selected' : ''}>Preparando</option>
                      <option value="listo" ${esListo ? 'selected' : ''}>Listo</option>
                    </select>
                  </div>
                </li>
              `;
            }).join('')}
          </ul>

          <div class="kds-card-footer">
            <span class="kds-progress-text">${Number(cmd.items_listos || 0)}/${Number(cmd.total_items || items.length)} listos</span>
            <button type="button" class="cocina-btn cocina-btn-success" data-marcar-lista="${idPedido}">
              <i data-lucide="check-circle-2"></i>
              <span>Comanda lista</span>
            </button>
          </div>
        </article>
      `;
    }).join('');

    refrescarIconos();
  }

  document.querySelectorAll('.cocina-tab').forEach((tab) => {
    tab.addEventListener('click', () => {
      document.querySelectorAll('.cocina-tab').forEach((t) => t.classList.remove('active'));
      tab.classList.add('active');
      filtroActual = tab.dataset.filtro || 'todos';
      cargarComandas();
    });
  });

  if (btnRefrescar) {
    btnRefrescar.addEventListener('click', () => cargarComandas());
  }

  document.addEventListener('change', async (e) => {
    const selectEl = e.target.closest('.kds-item-select');
    if (!selectEl) return;

    const detalleId = Number(selectEl.dataset.detalleId);
    const nuevoEstado = selectEl.value;

    try {
      const resp = await fetch(`${API_BASE}?action=cambiar_estado_item`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          detalle_id: detalleId,
          estado_cocina: nuevoEstado
        })
      });
      const data = await resp.json();
      if (resp.ok && data && data.ok) {
        await cargarComandas();
        mostrarAviso('Estado del platillo actualizado.');
      } else {
        mostrarAviso(data?.mensaje || 'No se pudo actualizar el estado del platillo.');
      }
    } catch (err) {
      mostrarAviso('Error de conexión al actualizar el platillo.');
    }
  });

  document.addEventListener('click', async (e) => {
    const btnLista = e.target.closest('[data-marcar-lista]');
    if (!btnLista) return;

    const pedidoId = Number(btnLista.dataset.marcarLista);
    try {
      const resp = await fetch(`${API_BASE}?action=marcar_lista`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ pedido_id: pedidoId })
      });
      const data = await resp.json();
      if (resp.ok && data && data.ok) {
        await cargarComandas();
        mostrarAviso(`ORD-${pedidoId} marcada como lista para servir.`);
      } else {
        mostrarAviso(data?.mensaje || 'No se pudo marcar la comanda como lista.');
      }
    } catch (err) {
      mostrarAviso('Error de conexión al marcar la comanda como lista.');
    }
  });

  refrescarIconos();
  cargarComandas();
})();