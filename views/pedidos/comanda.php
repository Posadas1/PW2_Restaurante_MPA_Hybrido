<?php
$seccionActiva = 'pedidos';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pedidos / Comandas - RestauranteApp</title>
  <link rel="stylesheet" href="/restaurante-app/public/css/style.css">
</head>
<body class="pedidos-page">
  <header class="pedidos-topbar">
    <a href="/restaurante-app/index.php?modulo=dashboard" class="pedidos-brand">
      <span class="pedidos-brand-badge">🍽️</span>
      <span>RestauranteApp</span>
    </a>

    <nav class="pedidos-nav-pills">
      <a href="/restaurante-app/index.php?modulo=dashboard" class="pedidos-nav-pill <?= $seccionActiva === 'dashboard' ? 'active' : '' ?>">Panel</a>
      <a href="/restaurante-app/index.php?modulo=pedidos" class="pedidos-nav-pill <?= $seccionActiva === 'pedidos' ? 'active' : '' ?>">Ordenes</a>
      <a href="/restaurante-app/index.php?modulo=mesas" class="pedidos-nav-pill <?= $seccionActiva === 'mesas' ? 'active' : '' ?>">Mesas</a>
      <a href="/restaurante-app/index.php?modulo=cocina" class="pedidos-nav-pill <?= $seccionActiva === 'cocina' ? 'active' : '' ?>">Cocina</a>
      <a href="/restaurante-app/index.php?modulo=caja" class="pedidos-nav-pill <?= $seccionActiva === 'caja' ? 'active' : '' ?>">Caja</a>
      <a href="/restaurante-app/index.php?modulo=menu" class="pedidos-nav-pill <?= $seccionActiva === 'menu' ? 'active' : '' ?>">Menú</a>
    </nav>

    <div class="pedidos-user-chip">
      <div>
        <div style="font-weight: 700;">Invitado</div>
        <div style="color: var(--pedidos-muted); font-size: 0.76rem;">Mesero</div>
      </div>
      <div class="pedidos-avatar">M</div>
    </div>
  </header>

  <main class="pedidos-main" id="appPedidos" data-api-base="/restaurante-app/app/controllers/PedidoController.php">
    <div id="toastBanner" class="pedido-toast-banner" role="status"></div>

    <div class="pedidos-toolbar">
      <div class="pedidos-module-title">
        <span>📋</span>
        <span>Pedidos / Comandas</span>
      </div>

      <div class="pedidos-toolbar-actions">
        <div class="pedidos-search-box">
          <input type="text" id="buscarOrden" class="pedidos-search-input" placeholder="Buscar por orden, mesa o cliente...">
        </div>
        <button type="button" class="pedidos-btn pedidos-btn-primary" id="btnAbrirNuevaOrden">
          <span>+</span>
          <span>Crear Nueva Orden</span>
        </button>
      </div>
    </div>

    <div class="pedidos-filter-row">
      <div class="pedidos-status-tabs" id="statusTabs">
        <button type="button" class="pedidos-status-tab active" data-estado="all">
          <span>Todas</span>
          <span class="pedidos-count-pill" id="countAll">0</span>
        </button>
        <button type="button" class="pedidos-status-tab" data-estado="in_progress">
          <span>En preparación</span>
          <span class="pedidos-count-pill" id="countProgress">0</span>
        </button>
        <button type="button" class="pedidos-status-tab" data-estado="ready">
          <span>Listas para servir</span>
          <span class="pedidos-count-pill" id="countReady">0</span>
        </button>
        <button type="button" class="pedidos-status-tab" data-estado="payment">
          <span>Por cobrar</span>
          <span class="pedidos-count-pill" id="countPayment">0</span>
        </button>
      </div>

      <select id="ordenarPor" class="pedidos-select-sort">
        <option value="latest">Ordenar: Más recientes</option>
        <option value="total_desc">Mayor monto</option>
        <option value="mesa_asc">Mesa (A–Z)</option>
      </select>
    </div>

    <section class="pedidos-grid" id="ordersGrid"></section>
  </main>

  <!-- Modal Detalle de Orden -->
  <div class="pedido-modal-backdrop" id="modalDetalle">
    <div class="pedido-modal-card">
      <div class="pedido-modal-header">
        <h2 class="pedido-modal-title" id="detalleTitulo">Detalle de Orden</h2>
        <button type="button" class="pedido-close-btn" data-cerrar="modalDetalle">✕</button>
      </div>
      <div id="detalleContenido"></div>
    </div>
  </div>

  <!-- Modal Crear Nueva Orden (Paso 1: Menú / Paso 2: Resumen) -->
  <div class="pedido-modal-backdrop" id="modalNuevaOrden">
    <div class="pedido-modal-card wide">
      <div class="pedido-modal-header">
        <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
          <h2 class="pedido-modal-title" id="builderTitulo">Seleccionar Menú</h2>
          <div class="pedido-stepper">
            <span class="pedido-step-chip active" id="step1Chip">1. Seleccionar Menú</span>
            <span>→</span>
            <span class="pedido-step-chip" id="step2Chip">2. Resumen de Orden</span>
          </div>
        </div>
        <button type="button" class="pedido-close-btn" data-cerrar="modalNuevaOrden">✕</button>
      </div>

      <!-- Paso 1: Selección del menú -->
      <div id="pasoMenu" class="pedido-builder-layout">
        <div>
          <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
            <strong>Lista del Menú</strong>
            <input type="text" id="buscarPlatoModal" class="pedidos-search-input" style="max-width: 260px;" placeholder="Buscar platillo...">
          </div>

          <div class="pedido-cat-pills" id="catPills"></div>
          <div class="pedido-menu-cards" id="menuCards"></div>
        </div>

        <aside class="pedido-cart-panel">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
            <strong>Detalle de la Orden</strong>
            <button type="button" class="pedidos-btn pedidos-btn-outline" style="padding: 6px 10px; font-size: 0.78rem;" id="btnResetCarrito">
              Limpiar todo
            </button>
          </div>

          <div id="carritoLista"></div>

          <div class="pedido-summary-lines">
            <div class="pedido-summary-line">
              <span>Subtotal</span>
              <span id="cartSubtotal">$0.00</span>
            </div>
            <div class="pedido-summary-line">
              <span>Impuesto (12%)</span>
              <span id="cartTax">$0.00</span>
            </div>
            <div class="pedido-summary-line pedido-summary-total">
              <span>Total a pagar</span>
              <span id="cartTotal">$0.00</span>
            </div>
          </div>

          <div style="margin-top: 14px;">
            <button type="button" class="pedidos-btn pedidos-btn-primary" style="width: 100%;" id="btnIrResumen">
              Continuar al resumen →
            </button>
          </div>
        </aside>
      </div>

      <!-- Paso 2: Información de mesa/cliente y confirmación -->
      <form id="formNuevaComanda" style="display: none;">
        <div class="pedido-builder-layout">
          <div>
            <h3 style="margin: 0 0 12px; font-size: 1rem;">Platillos en la comanda</h3>
            <div id="resumenItems"></div>

            <div class="pedido-summary-lines" style="max-width: 340px; margin-left: auto;">
              <div class="pedido-summary-line">
                <span>Subtotal</span>
                <span id="resSubtotal">$0.00</span>
              </div>
              <div class="pedido-summary-line">
                <span>Impuesto (12%)</span>
                <span id="resTax">$0.00</span>
              </div>
              <div class="pedido-summary-line pedido-summary-total">
                <span>Total</span>
                <span id="resTotal">$0.00</span>
              </div>
            </div>
          </div>

          <div class="pedido-cart-panel">
            <h3 style="margin: 0 0 12px; font-size: 1rem;">Datos de la mesa y cliente</h3>

            <div class="pedido-meta-grid">
              <div class="pedido-field-group">
                <label for="inputMesa">Número de mesa</label>
                <select id="inputMesa" name="mesa_id" required>
                  <option value="1" data-codigo="A1">Mesa A1</option>
                  <option value="2" data-codigo="A2">Mesa A2</option>
                  <option value="3" data-codigo="A3">Mesa A3</option>
                  <option value="4" data-codigo="A4">Mesa A4</option>
                  <option value="5" data-codigo="A5">Mesa A5</option>
                  <option value="6" data-codigo="A6">Mesa A6</option>
                  <option value="7" data-codigo="A7">Mesa A7</option>
                </select>
              </div>
              <div class="pedido-field-group">
                <label for="inputPersonas">Personas</label>
                <input type="number" id="inputPersonas" name="personas" min="1" max="20" value="2" required>
              </div>
            </div>

            <div class="pedido-field-group" style="margin-bottom: 12px;">
              <label for="inputCliente">Nombre del cliente</label>
              <input type="text" id="inputCliente" name="cliente_nombre" placeholder="Ej. Sofía López">
            </div>

            <div class="pedido-field-group" style="margin-bottom: 16px;">
              <label for="inputTipoServicio">Tipo de orden</label>
              <select id="inputTipoServicio" name="tipo_servicio">
                <option value="dine_in">En local (Dine In)</option>
                <option value="take_away">Para llevar (Take Away)</option>
              </select>
            </div>

            <div style="display: flex; gap: 10px;">
              <button type="button" class="pedidos-btn pedidos-btn-outline" id="btnVolverMenu">← Volver al menú</button>
              <button type="submit" class="pedidos-btn pedidos-btn-primary" style="flex: 1;" id="btnConfirmarComanda">
                Crear orden y enviar a cocina
              </button>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>

  <script src="/restaurante-app/public/js/pedidos.js"></script>
</body>
</html>