(() => {
  const MODO_DEMO = false;
  const appEl = document.getElementById('appPedidos');
  const API_BASE = appEl ? appEl.dataset.apiBase : '/restaurante-app/app/controllers/PedidoController.php';

  function refrescarIconosLucide() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  }

  function formatearMoneda(monto) {
    const valor = Number(monto || 0);
    return `L ${valor.toFixed(2)}`;
  }

  function svgDataUri(titulo, bgHex, accentHex) {
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="240" height="160" viewBox="0 0 240 160">
      <rect width="240" height="160" rx="14" fill="${bgHex}"/>
      <circle cx="120" cy="70" r="34" fill="${accentHex}" opacity="0.22"/>
      <text x="120" y="76" text-anchor="middle" font-family="system-ui, sans-serif" font-size="22" font-weight="700" fill="${accentHex}">MENÚ</text>
      <text x="120" y="124" text-anchor="middle" font-family="system-ui, sans-serif" font-size="13" font-weight="700" fill="#1f2937">${titulo}</text>
    </svg>`;
    return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg);
  }

  let categoriasBd = [];
  let platillos = [];
  let menuCargado = false;
  let ordenes = [];

  let filtroEstado = 'all';
  let categoriaActiva = 'Todas';
  let carrito = [];
  let ordenDestinoId = null;

  const ordersGridEl = document.getElementById('ordersGrid');
  const buscarOrdenEl = document.getElementById('buscarOrden');
  const ordenarPorEl = document.getElementById('ordenarPor');
  const toastEl = document.getElementById('toastBanner');
  const selectTipoServicioEl = document.getElementById('inputTipoServicio');
  const selectMesaEl = document.getElementById('inputMesa');
  const ayudaMesaEl = document.getElementById('ayudaMesa');

  function mostrarAviso(texto) {
    if (!toastEl) return;
    toastEl.textContent = texto;
    toastEl.style.display = 'block';
    clearTimeout(toastEl._timer);
    toastEl._timer = setTimeout(() => {
      toastEl.style.display = 'none';
    }, 4500);
  }

  function actualizarEstadoCampoMesa() {
    if (!selectTipoServicioEl || !selectMesaEl) return;
    const esLocal = selectTipoServicioEl.value === 'dine_in';
    selectMesaEl.required = esLocal;
    selectMesaEl.disabled = !esLocal;

    Array.from(selectMesaEl.options).forEach((opt) => {
      if (!opt.value) return;
      const estadoOpt = String(opt.dataset.estado || '').toLowerCase();
      opt.disabled = esLocal && estadoOpt === 'ocupada';
    });

    const seleccionada = selectMesaEl.options[selectMesaEl.selectedIndex];
    if (esLocal && (!seleccionada || seleccionada.disabled)) {
      const primeraLibre = Array.from(selectMesaEl.options).find((opt) => opt.value && !opt.disabled);
      selectMesaEl.value = primeraLibre ? primeraLibre.value : '';
    }

    if (ayudaMesaEl) {
      ayudaMesaEl.textContent = esLocal
        ? 'Solo se pueden elegir mesas disponibles para una orden nueva.'
        : 'Orden para llevar: no se asigna mesa en salón.';
    }
  }

  function calcularTotalOrden(orden) {
    return orden.items.reduce((sum, item) => sum + item.precio_unitario * item.cantidad, 0);
  }

  function actualizarContadores() {
    document.getElementById('countAll').textContent = ordenes.length;
    document.getElementById('countProgress').textContent = ordenes.filter((o) => o.estado === 'in_progress').length;
    document.getElementById('countReady').textContent = ordenes.filter((o) => o.estado === 'ready').length;
    document.getElementById('countPayment').textContent = ordenes.filter((o) => o.estado === 'payment').length;
  }

  function etiquetaEstado(estado) {
    if (estado === 'in_progress') {
      return { texto: 'En preparación', clase: 'pedido-badge-progress', icono: 'flame' };
    }
    if (estado === 'ready') {
      return { texto: 'Lista para servir', clase: 'pedido-badge-ready', icono: 'bell' };
    }
    return { texto: 'Por cobrar', clase: 'pedido-badge-payment', icono: 'wallet' };
  }

  function etiquetaTipo(tipo) {
    return tipo === 'take_away' ? 'Para llevar' : 'En local';
  }

  function mapearEstadoBd(estadoBd) {
    const st = String(estadoBd || '').toLowerCase();
    if (st === 'listo' || st === 'ready') {
      return { estado: 'ready', progreso: 100 };
    }
    if (st === 'por_cobrar' || st === 'entregado' || st === 'pagado' || st === 'facturado' || st === 'payment') {
      return { estado: 'payment', progreso: 100 };
    }
    return { estado: 'in_progress', progreso: 25 };
  }

  function parsearNotasGenerales(notas) {
    let cliente = 'Cliente de mostrador';
    let personas = 2;
    let tipoServicio = 'dine_in';

    if (!notas) {
      return { cliente, personas, tipoServicio };
    }

    const partes = String(notas).split('|').map((p) => p.trim());
    for (const parte of partes) {
      if (parte.toLowerCase().startsWith('cliente:')) {
        cliente = parte.slice(8).trim() || cliente;
      } else if (parte.toLowerCase().startsWith('personas:')) {
        const n = Number(parte.slice(9).trim());
        if (n > 0) personas = n;
      } else if (parte.toLowerCase().startsWith('servicio:')) {
        const srv = parte.slice(9).trim().toLowerCase();
        if (srv.includes('take')) tipoServicio = 'take_away';
      }
    }

    return { cliente, personas, tipoServicio };
  }

  function normalizarPlatillosBd(listaPlatillos = []) {
    return listaPlatillos.map((p) => {
      const nombre = p.nombre || p.NOMBRE || `Platillo #${p.id ?? p.ID_PLATILLO ?? ''}`;
      const disponibleRaw = p.disponible !== undefined ? p.disponible : p.DISPONIBLE;
      const disponible = disponibleRaw === true || Number(disponibleRaw) === 1;
      const imagenUrl = String(p.imagen_url || p.IMAGEN_URL || '').trim();

      return {
        id: Number(p.id ?? p.ID_PLATILLO),
        nombre,
        categoria_id: Number(p.id_categoria ?? p.ID_CATEGORIA ?? 0),
        categoria: p.categoria || p.CATEGORIA || 'General',
        precio: Number(p.precio ?? p.PRECIO ?? 0),
        disponible,
        descripcion: p.descripcion || p.DESCRIPCION || '',
        imagen: imagenUrl || svgDataUri(nombre, '#fff7ed', '#ea580c')
      };
    });
  }

  async function cargarMenuDesdeServidor(forzar = false) {
    if (MODO_DEMO) {
      menuCargado = true;
      return;
    }

    if (menuCargado && !forzar) {
      return;
    }

    try {
      const resp = await fetch(`${API_BASE}?action=menu`);
      const data = await resp.json();
      if (resp.ok && data && data.ok) {
        categoriasBd = Array.isArray(data.categorias) ? data.categorias : [];
        platillos = Array.isArray(data.platillos) ? normalizarPlatillosBd(data.platillos) : [];
        menuCargado = true;
      } else {
        categoriasBd = [];
        platillos = [];
        mostrarAviso(data?.mensaje || 'No se pudo cargar el menú desde la base de datos.');
      }
    } catch (err) {
      categoriasBd = [];
      platillos = [];
      mostrarAviso('Error de conexión al cargar el menú.');
    }
  }

  function normalizarItemsDetalle(itemsDetallados = []) {
    return itemsDetallados.map((it) => {
      const platoRef = platillos.find((p) => Number(p.id) === Number(it.ID_PLATILLO));
      const nombrePlatillo = it.NOMBRE_PLATILLO || (platoRef ? platoRef.nombre : `Platillo #${it.ID_PLATILLO}`);
      const estCocina = String(it.ESTADO_COCINA || '').toLowerCase();
      return {
        platillo_id: Number(it.ID_PLATILLO),
        nombre: nombrePlatillo,
        cantidad: Number(it.CANTIDAD || 1),
        precio_unitario: Number(it.PRECIO_UNITARIO || 0),
        nota: it.OBSERVACIONES || '',
        estado_item: (estCocina === 'listo' || estCocina === 'servido') ? 'Servido' : 'Preparando',
        imagen: it.IMAGEN_URL || (platoRef ? platoRef.imagen : svgDataUri(nombrePlatillo, '#fff7ed', '#ea580c'))
      };
    });
  }

  function normalizarPedidoDesdeBd(row, itemsDetallados = []) {
    const id = Number(row.ID_PEDIDO);
    const stInfo = mapearEstadoBd(row.ESTADO);
    const meta = parsearNotasGenerales(row.NOTAS_GENERALES);
    const totalEstimado = Number(row.TOTAL_ESTIMADO ?? 0);
    const totalItems = Number(row.TOTAL_ITEMS ?? 0);
    const numeroMesaStr = row.NUMERO_MESA ? String(row.NUMERO_MESA).trim() : '';
    const mesaCodigo = meta.tipoServicio === 'take_away'
      ? 'LLEVAR'
      : (numeroMesaStr
        ? (/^m/i.test(numeroMesaStr) ? numeroMesaStr : `M${numeroMesaStr}`)
        : `A${row.ID_MESA}`);

    const items = itemsDetallados.length > 0
      ? normalizarItemsDetalle(itemsDetallados)
      : (totalItems > 0 ? [{
          platillo_id: 0,
          nombre: `Ver detalle (${totalItems} ítem(s))`,
          cantidad: 1,
          precio_unitario: totalEstimado,
          nota: '',
          estado_item: 'Preparando',
          imagen: svgDataUri('Comanda', '#fff7ed', '#ea580c')
        }] : []);

    return {
      id,
      codigo: `ORD-${id}`,
      tipo_servicio: meta.tipoServicio,
      fecha: row.CREADO_EN || 'Hoy',
      mesa_id: Number(row.ID_MESA),
      mesa_codigo: mesaCodigo,
      cliente_nombre: meta.cliente,
      personas: meta.personas,
      estado: stInfo.estado,
      progreso: stInfo.progreso,
      total_items_bd: totalItems,
      _detalleCargado: itemsDetallados.length > 0,
      items
    };
  }

  async function cargarOrdenesDesdeServidor() {
    if (MODO_DEMO) {
      renderOrdenes();
      return;
    }

    try {
      const resp = await fetch(`${API_BASE}?action=listar`);
      const data = await resp.json();
      ordenes = (data && data.ok && Array.isArray(data.pedidos))
        ? data.pedidos.map((row) => normalizarPedidoDesdeBd(row, []))
        : [];
    } catch (err) {
      ordenes = [];
      mostrarAviso('No se pudieron cargar las órdenes desde el servidor.');
    }
    renderOrdenes();
  }

  function renderOrdenes() {
    actualizarContadores();
    const consulta = buscarOrdenEl.value.trim().toLowerCase();
    const criterio = ordenarPorEl.value;

    let lista = ordenes.filter((o) => {
      const coincideEstado = filtroEstado === 'all' || o.estado === filtroEstado;
      const coincideTexto =
        o.codigo.toLowerCase().includes(consulta) ||
        o.cliente_nombre.toLowerCase().includes(consulta) ||
        o.mesa_codigo.toLowerCase().includes(consulta);
      return coincideEstado && coincideTexto;
    });

    if (criterio === 'total_desc') {
      lista = [...lista].sort((a, b) => calcularTotalOrden(b) - calcularTotalOrden(a));
    } else if (criterio === 'mesa_asc') {
      lista = [...lista].sort((a, b) => a.mesa_codigo.localeCompare(b.mesa_codigo));
    }

    if (lista.length === 0) {
      ordersGridEl.innerHTML = `
        <div class="pedido-card" style="grid-column: 1 / -1; text-align: center; padding: 36px;">
          <div style="display: inline-flex; justify-content: center; margin-bottom: 8px; color: var(--pedidos-muted);">
            <i data-lucide="inbox"></i>
          </div>
          <div style="font-weight: 700; margin-bottom: 4px;">No hay comandas que coincidan</div>
          <div style="color: var(--pedidos-muted); font-size: 0.88rem;">Cambia el filtro de estado o crea una nueva orden.</div>
        </div>
      `;
      refrescarIconosLucide();
      return;
    }

    ordersGridEl.innerHTML = lista.map((orden) => {
      const st = etiquetaEstado(orden.estado);
      const total = calcularTotalOrden(orden);
      const totalItems = (!orden._detalleCargado && orden.total_items_bd > 0)
        ? orden.total_items_bd
        : orden.items.reduce((acc, i) => acc + i.cantidad, 0);

      return `
        <article class="pedido-card" data-orden-id="${orden.id}">
          <div class="pedido-top">
            <span class="pedido-code"><i data-lucide="receipt-text"></i> ${orden.codigo} • ${etiquetaTipo(orden.tipo_servicio)}</span>
            <span class="pedido-date"><i data-lucide="clock"></i> ${orden.fecha}</span>
          </div>

          <div class="pedido-customer-row">
            <div class="pedido-table-tag">${orden.mesa_codigo}</div>
            <div>
              <div class="pedido-customer-label">Cliente</div>
              <div class="pedido-customer-name">${orden.cliente_nombre}</div>
            </div>
          </div>

          <div class="pedido-progress-box">
            <span class="${st.clase}"><i data-lucide="${st.icono}"></i> ${orden.progreso}% ${st.texto}</span>
            <span style="color: var(--pedidos-muted);">${totalItems} ítem(s)</span>
          </div>

          <table class="pedido-items-table">
            <thead>
              <tr>
                <th>Platillo</th>
                <th>Cant.</th>
                <th>Precio</th>
              </tr>
            </thead>
            <tbody>
              ${orden.items.map((item) => `
                <tr>
                  <td>${item.nombre}</td>
                  <td>${item.cantidad}</td>
                  <td>${formatearMoneda(item.precio_unitario * item.cantidad)}</td>
                </tr>
              `).join('')}
            </tbody>
          </table>

          <div class="pedido-total-row">
            <span>Total</span>
            <span></span>
            <span>${formatearMoneda(total)}</span>
          </div>

          <div class="pedido-actions">
            <button type="button" class="pedidos-btn pedidos-btn-outline" data-accion="detalle" data-id="${orden.id}">
              <i data-lucide="eye"></i>
              <span>Ver detalle</span>
            </button>
            <button type="button" class="pedidos-btn pedidos-btn-soft" data-accion="cobrar" data-codigo="${orden.codigo}">
              <i data-lucide="banknote"></i>
              <span>Cobrar</span>
            </button>
          </div>
        </article>
      `;
    }).join('');

    refrescarIconosLucide();
  }

  function pintarModalDetalle(orden) {
    const total = calcularTotalOrden(orden);
    document.getElementById('detalleTitulo').textContent = `Detalle de Orden • ${orden.codigo}`;
    document.getElementById('detalleContenido').innerHTML = `
      <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px; flex-wrap: wrap;">
        <div class="pedido-customer-row">
          <div class="pedido-table-tag">${orden.mesa_codigo}</div>
          <div>
            <div class="pedido-customer-label">${etiquetaTipo(orden.tipo_servicio)} • ${orden.personas} personas</div>
            <div class="pedido-customer-name">${orden.cliente_nombre}</div>
          </div>
        </div>
        <span style="font-size: 0.82rem; color: var(--pedidos-muted);">${orden.fecha}</span>
      </div>

      ${orden.items.map((item) => {
        const esServido = item.estado_item === 'Servido';
        return `
          <div class="pedido-detail-item-card">
            <div class="pedido-detail-item-top">
              <span class="${esServido ? 'pedido-pill-green' : 'pedido-pill-amber'}">
                <i data-lucide="${esServido ? 'check-circle-2' : 'flame'}"></i>
                <span>${item.estado_item}</span>
              </span>
              <span>x${item.cantidad}</span>
            </div>
            <div class="pedido-detail-item-body">
              <img src="${item.imagen}" alt="${item.nombre}" class="pedido-plato-thumb">
              <div style="flex: 1;">
                <div style="font-weight: 700;">${item.nombre}</div>
                <div style="font-size: 0.8rem; color: var(--pedidos-muted);">
                  ${item.nota ? 'Nota: ' + item.nota : 'Sin notas especiales'}
                </div>
              </div>
              <div style="font-weight: 700;">${formatearMoneda(item.precio_unitario * item.cantidad)}</div>
            </div>
          </div>
        `;
      }).join('')}

      <div class="pedido-summary-lines">
        <div class="pedido-summary-line pedido-summary-total">
          <span>Total de la orden</span>
          <span>${formatearMoneda(total)}</span>
        </div>
      </div>

      <div style="display: flex; gap: 10px; margin-top: 16px; flex-wrap: wrap;">
        <button type="button" class="pedidos-btn pedidos-btn-outline" style="flex: 1;" data-cerrar="modalDetalle">
          <i data-lucide="x"></i>
          <span>Cerrar</span>
        </button>
        <button type="button" class="pedidos-btn pedidos-btn-soft" style="flex: 1;" id="btnAgregarAOrden" data-pedido-id="${orden.id}">
          <i data-lucide="plus-circle"></i>
          <span>Agregar platillos</span>
        </button>
        <button type="button" class="pedidos-btn pedidos-btn-primary" style="flex: 1;" id="btnDetalleNuevaOrden">
          <i data-lucide="plus"></i>
          <span>Nueva Orden</span>
        </button>
      </div>
    `;

    document.getElementById('modalDetalle').classList.add('open');
    refrescarIconosLucide();
  }

  async function abrirDetalle(ordenId) {
    const orden = ordenes.find((o) => Number(o.id) === Number(ordenId));
    if (!orden) return;

    if (!MODO_DEMO) {
      try {
        const resp = await fetch(`${API_BASE}?action=detalle&id=${orden.id}`);
        const data = await resp.json();
        if (data && data.ok && data.pedido && Array.isArray(data.pedido.items) && data.pedido.items.length > 0) {
          orden.items = normalizarItemsDetalle(data.pedido.items);
          orden._detalleCargado = true;
          renderOrdenes();
        }
      } catch (err) {
        mostrarAviso('No se pudo cargar el detalle completo de la orden.');
      }
    }

    pintarModalDetalle(orden);
  }

  function cerrarModal(id) {
    document.getElementById(id).classList.remove('open');
    if (id === 'modalNuevaOrden') {
      ordenDestinoId = null;
    }
  }

  async function abrirNuevaOrden() {
    ordenDestinoId = null;
    categoriaActiva = 'Todas';
    document.getElementById('buscarPlatoModal').value = '';
    actualizarEstadoCampoMesa();
    mostrarPaso(1);
    document.getElementById('modalNuevaOrden').classList.add('open');
    await cargarMenuDesdeServidor(true);
    renderCategorias();
    renderMenuBuilder();
    renderCarrito();
    refrescarIconosLucide();
  }

  async function abrirAgregarAOrden(pedidoId) {
    ordenDestinoId = Number(pedidoId);
    carrito = [];
    categoriaActiva = 'Todas';
    document.getElementById('buscarPlatoModal').value = '';
    mostrarPaso(1);
    document.getElementById('modalNuevaOrden').classList.add('open');
    await cargarMenuDesdeServidor(true);
    renderCategorias();
    renderMenuBuilder();
    renderCarrito();
    refrescarIconosLucide();
  }

  async function agregarItemsAOrdenEnServidor(pedidoId, items) {
    const respuesta = await fetch(`${API_BASE}?action=agregar_items`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        pedido_id: Number(pedidoId),
        items
      })
    });
    return await respuesta.json();
  }

  function mostrarPaso(paso) {
    const esPaso1 = paso === 1;
    document.getElementById('pasoMenu').style.display = esPaso1 ? 'grid' : 'none';
    document.getElementById('formNuevaComanda').style.display = esPaso1 ? 'none' : 'block';
    document.getElementById('step1Chip').classList.toggle('active', esPaso1);
    document.getElementById('step2Chip').classList.toggle('active', !esPaso1);
    document.getElementById('builderTitulo').textContent = esPaso1 ? 'Seleccionar Menú' : 'Resumen de Orden';
    refrescarIconosLucide();
  }

  function renderCategorias() {
    const nombresDesdeCategorias = categoriasBd
      .map((c) => c.nombre || c.NOMBRE)
      .filter(Boolean);
    const nombresDesdePlatillos = platillos
      .map((p) => p.categoria)
      .filter(Boolean);

    const cats = ['Todas', ...new Set([...nombresDesdeCategorias, ...nombresDesdePlatillos])];
    if (!cats.includes(categoriaActiva)) {
      categoriaActiva = 'Todas';
    }

    const pillsEl = document.getElementById('catPills');
    pillsEl.innerHTML = cats.map((c) => {
      const cant = c === 'Todas'
        ? platillos.length
        : platillos.filter((p) => p.categoria === c).length;
      return `
        <button type="button" class="pedido-cat-pill ${categoriaActiva === c ? 'active' : ''}" data-cat="${c}">
          ${c} (${cant})
        </button>
      `;
    }).join('');
  }

  function renderMenuBuilder() {
    const texto = document.getElementById('buscarPlatoModal').value.trim().toLowerCase();
    const filtrados = platillos.filter((p) => {
      const matchCat = categoriaActiva === 'Todas' || p.categoria === categoriaActiva;
      const matchTxt = p.nombre.toLowerCase().includes(texto) || p.descripcion.toLowerCase().includes(texto);
      return matchCat && matchTxt;
    });

    if (filtrados.length === 0) {
      document.getElementById('menuCards').innerHTML = `
        <div style="grid-column: 1 / -1; text-align: center; padding: 28px; color: var(--pedidos-muted); font-size: 0.9rem;">
          No hay platillos disponibles en esta categoría o búsqueda.
        </div>
      `;
      refrescarIconosLucide();
      return;
    }

    document.getElementById('menuCards').innerHTML = filtrados.map((p) => `
      <div class="pedido-menu-item" data-platillo-id="${p.id}">
        <div class="pedido-menu-img-wrap">
          <img src="${p.imagen}" alt="${p.nombre}" class="pedido-menu-img">
          <span class="pedido-avail-badge ${p.disponible ? '' : 'no'}">
            ${p.disponible ? 'Disponible' : 'Agotado'}
          </span>
        </div>
        <div class="pedido-menu-body">
          <div>
            <div style="font-weight: 700; font-size: 0.9rem; margin-bottom: 4px;">${p.nombre}</div>
            <p class="pedido-menu-desc">${p.descripcion}</p>
          </div>
          <div class="pedido-menu-footer">
            <span class="pedido-menu-price">${formatearMoneda(p.precio)}</span>
            <button
              type="button"
              class="pedidos-btn pedidos-btn-soft"
              style="padding: 6px 10px; font-size: 0.78rem;"
              data-agregar-id="${p.id}"
              ${p.disponible ? '' : 'disabled'}
            >
              <i data-lucide="plus"></i>
              <span>Agregar</span>
            </button>
          </div>
        </div>
      </div>
    `).join('');

    refrescarIconosLucide();
  }

  function agregarAlCarrito(idPlato) {
    const plato = platillos.find((p) => Number(p.id) === Number(idPlato));
    if (!plato || !plato.disponible) return;

    const existente = carrito.find((item) => item.platillo_id === plato.id);
    if (existente) {
      existente.cantidad += 1;
    } else {
      carrito.push({
        platillo_id: plato.id,
        nombre: plato.nombre,
        precio_unitario: plato.precio,
        imagen: plato.imagen,
        cantidad: 1,
        nota: ''
      });
    }
    renderCarrito();
  }

  function cambiarCantCarrito(idPlato, delta) {
    const idx = carrito.findIndex((i) => Number(i.platillo_id) === Number(idPlato));
    if (idx === -1) return;
    carrito[idx].cantidad += delta;
    if (carrito[idx].cantidad <= 0) carrito.splice(idx, 1);
    renderCarrito();
  }

  function obtenerTotalesCarrito() {
    const subtotal = carrito.reduce((acc, i) => acc + i.precio_unitario * i.cantidad, 0);
    const impuesto = 0.15 * subtotal; // 15% de impuesto
    const total = subtotal + impuesto;
    return { subtotal, impuesto, total };
  }

  function renderCarrito() {
    const listaEl = document.getElementById('carritoLista');
    if (carrito.length === 0) {
      listaEl.innerHTML = `
        <div style="text-align: center; padding: 24px 10px; color: var(--pedidos-muted); font-size: 0.86rem;">
          Aún no hay platillos en la comanda.<br>Selecciona del menú para agregar.
        </div>
      `;
    } else {
      listaEl.innerHTML = carrito.map((item) => `
        <div class="pedido-cart-item" data-item-id="${item.platillo_id}">
          <div class="pedido-cart-top">
            <img src="${item.imagen}" alt="${item.nombre}" class="pedido-plato-thumb" style="width: 48px; height: 48px;">
            <div style="flex: 1;">
              <div style="font-weight: 700; font-size: 0.88rem;">${item.nombre}</div>
              <div style="font-size: 0.8rem; color: var(--pedidos-muted);">${formatearMoneda(item.precio_unitario * item.cantidad)}</div>
            </div>
          </div>
          <div class="pedido-qty-box">
            <button type="button" class="pedido-qty-btn" data-qty-id="${item.platillo_id}" data-delta="-1" aria-label="Restar">
              <i data-lucide="minus"></i>
            </button>
            <span style="font-weight: 700; font-size: 0.86rem; min-width: 20px; text-align: center;">${item.cantidad}</span>
            <button type="button" class="pedido-qty-btn" data-qty-id="${item.platillo_id}" data-delta="1" aria-label="Sumar">
              <i data-lucide="plus"></i>
            </button>
            <button type="button" class="pedido-qty-btn" style="margin-left: auto; color: var(--pedidos-red-text);" data-eliminar-id="${item.platillo_id}" title="Quitar platillo" aria-label="Quitar platillo">
              <i data-lucide="x"></i>
            </button>
          </div>
          <input
            type="text"
            class="pedido-note-field"
            data-nota-id="${item.platillo_id}"
            placeholder="Nota (ej. sin cebolla, bien cocido)..."
            value="${item.nota.replace(/"/g, '&quot;')}"
          >
        </div>
      `).join('');
    }

    const { subtotal, impuesto, total } = obtenerTotalesCarrito();
    document.getElementById('cartSubtotal').textContent = formatearMoneda(subtotal);
    document.getElementById('cartTax').textContent = formatearMoneda(impuesto);
    document.getElementById('cartTotal').textContent = formatearMoneda(total);
    refrescarIconosLucide();
  }

  function renderResumen() {
    document.getElementById('resumenItems').innerHTML = carrito.map((item) => `
      <div class="pedido-detail-item-card">
        <div class="pedido-detail-item-body">
          <img src="${item.imagen}" alt="${item.nombre}" class="pedido-plato-thumb" style="width: 52px; height: 52px;">
          <div style="flex: 1;">
            <div style="font-weight: 700;">${item.nombre}</div>
            <div style="font-size: 0.8rem; color: var(--pedidos-muted);">${item.nota ? 'Nota: ' + item.nota : 'Sin notas'}</div>
          </div>
          <div style="text-align: right;">
            <div style="font-weight: 700;">${formatearMoneda(item.precio_unitario * item.cantidad)}</div>
            <div style="font-size: 0.78rem; color: var(--pedidos-muted);">x${item.cantidad}</div>
          </div>
        </div>
      </div>
    `).join('');

    const { subtotal, impuesto, total } = obtenerTotalesCarrito();
    document.getElementById('resSubtotal').textContent = formatearMoneda(subtotal);
    document.getElementById('resTax').textContent = formatearMoneda(impuesto);
    document.getElementById('resTotal').textContent = formatearMoneda(total);
  }

  async function guardarComandaEnServidor(payload) {
    if (MODO_DEMO) {
      const nuevoId = 107 + ordenes.length;
      return {
        ok: true,
        id: nuevoId,
        codigo: `ORD-${nuevoId}`,
        data: payload
      };
    }

    const respuesta = await fetch(`${API_BASE}?action=crear`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    return await respuesta.json();
  }

  document.addEventListener('click', (e) => {
    const closeTarget = e.target.closest('[data-cerrar]');
    if (closeTarget) {
      cerrarModal(closeTarget.dataset.cerrar);
      return;
    }

    const addOrderBtn = e.target.closest('#btnAgregarAOrden');
    if (addOrderBtn) {
      cerrarModal('modalDetalle');
      abrirAgregarAOrden(addOrderBtn.dataset.pedidoId);
      return;
    }

    if (e.target.closest('#btnDetalleNuevaOrden')) {
      cerrarModal('modalDetalle');
      abrirNuevaOrden();
      return;
    }

    const accionBtn = e.target.closest('[data-accion]');
    if (accionBtn) {
      if (accionBtn.dataset.accion === 'detalle') {
        abrirDetalle(accionBtn.dataset.id);
      } else if (accionBtn.dataset.accion === 'cobrar') {
        mostrarAviso(`Vista previa: la orden ${accionBtn.dataset.codigo} está lista para pasar al módulo de Caja.`);
      }
      return;
    }

    const catBtn = e.target.closest('[data-cat]');
    if (catBtn) {
      categoriaActiva = catBtn.dataset.cat;
      renderCategorias();
      renderMenuBuilder();
      return;
    }

    const addBtn = e.target.closest('[data-agregar-id]');
    if (addBtn) {
      agregarAlCarrito(addBtn.dataset.agregarId);
      return;
    }

    const qtyBtn = e.target.closest('[data-qty-id]');
    if (qtyBtn) {
      cambiarCantCarrito(qtyBtn.dataset.qtyId, Number(qtyBtn.dataset.delta));
      return;
    }

    const delBtn = e.target.closest('[data-eliminar-id]');
    if (delBtn) {
      carrito = carrito.filter((i) => Number(i.platillo_id) !== Number(delBtn.dataset.eliminarId));
      renderCarrito();
    }
  });

  document.addEventListener('input', (e) => {
    if (e.target.matches('[data-nota-id]')) {
      const item = carrito.find((i) => Number(i.platillo_id) === Number(e.target.dataset.notaId));
      if (item) item.nota = e.target.value;
    }
  });

  if (selectTipoServicioEl) {
    selectTipoServicioEl.addEventListener('change', actualizarEstadoCampoMesa);
  }

  document.querySelectorAll('.pedidos-status-tab').forEach((tab) => {
    tab.addEventListener('click', () => {
      document.querySelectorAll('.pedidos-status-tab').forEach((t) => t.classList.remove('active'));
      tab.classList.add('active');
      filtroEstado = tab.dataset.estado;
      renderOrdenes();
    });
  });

  buscarOrdenEl.addEventListener('input', renderOrdenes);
  ordenarPorEl.addEventListener('change', renderOrdenes);
  document.getElementById('buscarPlatoModal').addEventListener('input', renderMenuBuilder);
  document.getElementById('btnAbrirNuevaOrden').addEventListener('click', abrirNuevaOrden);

  document.getElementById('btnResetCarrito').addEventListener('click', () => {
    carrito = [];
    renderCarrito();
  });

  document.getElementById('btnIrResumen').addEventListener('click', () => {
    if (carrito.length === 0) {
      mostrarAviso('Agrega al menos un platillo disponible antes de continuar al resumen.');
      return;
    }
    actualizarEstadoCampoMesa();
    renderResumen();
    mostrarPaso(2);
  });

  document.getElementById('btnVolverMenu').addEventListener('click', () => mostrarPaso(1));

  document.getElementById('formNuevaComanda').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (carrito.length === 0) return;

    const itemsPayload = carrito.map((i) => ({
      platillo_id: i.platillo_id,
      cantidad: i.cantidad,
      precio_unitario: i.precio_unitario,
      subtotal: Number((i.precio_unitario * i.cantidad).toFixed(2)),
      nota: i.nota.trim()
    }));

    if (ordenDestinoId) {
      const idActualizado = ordenDestinoId;
      const resAppend = await agregarItemsAOrdenEnServidor(idActualizado, itemsPayload);
      if (resAppend.ok) {
        ordenDestinoId = null;
        carrito = [];
        document.getElementById('formNuevaComanda').reset();
        actualizarEstadoCampoMesa();
        cerrarModal('modalNuevaOrden');
        await cargarOrdenesDesdeServidor();
        await abrirDetalle(idActualizado);
        mostrarAviso(`Se agregaron platillos a la orden ORD-${idActualizado}.`);
      } else {
        mostrarAviso(resAppend.mensaje || 'No se pudieron agregar los platillos a la orden.');
      }
      return;
    }

    const tipoServicio = selectTipoServicioEl ? selectTipoServicioEl.value : 'dine_in';
    const optionMesa = selectMesaEl ? selectMesaEl.options[selectMesaEl.selectedIndex] : null;
    const mesaId = selectMesaEl ? Number(selectMesaEl.value) : 0;

    if (tipoServicio === 'dine_in' && (!mesaId || mesaId <= 0)) {
      mostrarAviso('Debes asignar una mesa para las órdenes en local.');
      return;
    }

    const estadoMesaSel = optionMesa ? String(optionMesa.dataset.estado || '').toLowerCase() : '';
    if (tipoServicio === 'dine_in' && estadoMesaSel === 'ocupada') {
      mostrarAviso('Esa mesa ya está ocupada. Abre el pedido activo y usa "Agregar platillos".');
      return;
    }

    const mesaIdFinal = mesaId > 0 ? mesaId : 1;
    const mesaCodigo = tipoServicio === 'take_away'
      ? 'LLEVAR'
      : ((optionMesa && optionMesa.dataset.codigo) ? optionMesa.dataset.codigo : `M${mesaIdFinal}`);
    const personas = Number(document.getElementById('inputPersonas').value) || 2;
    const clienteNombre = document.getElementById('inputCliente').value.trim() || 'Cliente de mostrador';
    const totales = obtenerTotalesCarrito();

    const payload = {
      mesa_id: mesaIdFinal,
      mesa_codigo: mesaCodigo,
      cliente_nombre: clienteNombre,
      personas,
      tipo_servicio: tipoServicio,
      subtotal: Number(totales.subtotal.toFixed(2)),
      impuesto: Number(totales.impuesto.toFixed(2)),
      total: Number(totales.total.toFixed(2)),
      items: itemsPayload
    };

    const res = await guardarComandaEnServidor(payload);
    if (res.ok) {
      carrito = [];
      document.getElementById('formNuevaComanda').reset();
      actualizarEstadoCampoMesa();
      cerrarModal('modalNuevaOrden');
      await cargarOrdenesDesdeServidor();
      mostrarAviso(
        tipoServicio === 'dine_in'
          ? `Comanda ${res.codigo} creada para Mesa ${mesaCodigo} (${clienteNombre}) y lista para cocina.`
          : `Comanda ${res.codigo} para llevar (${clienteNombre}) creada y lista para cocina.`
      );
    } else {
      mostrarAviso(res.mensaje || 'No se pudo guardar la comanda.');
    }
  });

  actualizarEstadoCampoMesa();
  refrescarIconosLucide();
  cargarOrdenesDesdeServidor();
})();
