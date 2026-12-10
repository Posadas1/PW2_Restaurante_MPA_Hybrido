<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';

$usuarioNombre = $_SESSION['usuario_nombre'] ?? 'Invitado';
$usuarioRol = $_SESSION['usuario_rol'] ?? 'Mesero';
$seccionActiva = 'pedidos';

$mesasBd = [];
try {
    $pdo = Database::getConnection();
    $stmtMesas = $pdo->query("SELECT ID_MESA, NUMERO_MESA, ESTADO FROM mesas ORDER BY ID_MESA ASC");
    $mesasBd = $stmtMesas ? $stmtMesas->fetchAll() : [];
} catch (Throwable $e) {
    $mesasBd = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pedidos / Comandas - RestauranteApp</title>
  <link rel="stylesheet" href="/restaurante-app/public/css/style.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="pedidos-page">
  <header class="topbar">
    <a href="/restaurante-app/index.php?modulo=dashboard" class="topbar-brand">
      <span>RestauranteApp</span>
    </a>

    <nav class="nav-pills" aria-label="Navegación principal">
      <a href="/restaurante-app/index.php?modulo=dashboard" class="nav-pill <?= $seccionActiva === 'panel' ? 'active' : '' ?>">
        <span class="nav-icon"><i data-lucide="layout-dashboard"></i></span>
        <span>Panel</span>
      </a>
      <a href="/restaurante-app/index.php?modulo=pedidos" class="nav-pill <?= $seccionActiva === 'pedidos' ? 'active' : '' ?>">
        <span class="nav-icon"><i data-lucide="clipboard-list"></i></span>
        <span>Ordenes</span>
      </a>
      <a href="/restaurante-app/index.php?modulo=mesas" class="nav-pill <?= $seccionActiva === 'mesas' ? 'active' : '' ?>">
        <span class="nav-icon"><i data-lucide="armchair"></i></span>
        <span>Mesas</span>
      </a>
      <a href="/restaurante-app/index.php?modulo=cocina" class="nav-pill <?= $seccionActiva === 'cocina' ? 'active' : '' ?>">
        <span class="nav-icon"><i data-lucide="chef-hat"></i></span>
        <span>Cocina</span>
      </a>
      <a href="/restaurante-app/index.php?modulo=caja" class="nav-pill <?= $seccionActiva === 'caja' ? 'active' : '' ?>">
        <span class="nav-icon"><i data-lucide="receipt"></i></span>
        <span>Caja</span>
      </a>
      <a href="/restaurante-app/index.php?modulo=facturacion" class="nav-pill">
        <span class="nav-icon"><i data-lucide="receipt-text"></i></span>
        <span>Facturación</span>
      </a>
      <a href="/restaurante-app/index.php?modulo=menu" class="nav-pill <?= $seccionActiva === 'menu' ? 'active' : '' ?>">
        <span class="nav-icon"><i data-lucide="book-open"></i></span>
        <span>Menú</span>
      </a>
    </nav>

    <div class="topbar-user">
      <div class="user-badge">
        <div>
          <span class="user-name"><?= htmlspecialchars($usuarioNombre, ENT_QUOTES, 'UTF-8') ?></span>
          <span class="user-role"><?= htmlspecialchars($usuarioRol, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
      </div>
    </div>
  </header>

  <main class="pedidos-main" id="appPedidos" data-api-base="/restaurante-app/app/controllers/PedidoController.php">
    <div id="toastBanner" class="pedido-toast-banner" role="status"></div>

    <div class="pedidos-toolbar">
      <div class="pedidos-module-title">
        <i data-lucide="clipboard-list"></i>
        <span>Pedidos / Comandas</span>
      </div>

      <div class="pedidos-toolbar-actions">
        <div class="pedidos-search-box">
          <i data-lucide="search"></i>
          <input type="text" id="buscarOrden" class="pedidos-search-input" placeholder="Buscar por orden, mesa o cliente...">
        </div>
        <button type="button" class="pedidos-btn pedidos-btn-primary" id="btnAbrirNuevaOrden">
          <i data-lucide="plus"></i>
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
          <i data-lucide="flame"></i>
          <span>En preparación</span>
          <span class="pedidos-count-pill" id="countProgress">0</span>
        </button>
        <button type="button" class="pedidos-status-tab" data-estado="ready">
          <i data-lucide="bell"></i>
          <span>Listas para servir</span>
          <span class="pedidos-count-pill" id="countReady">0</span>
        </button>
        <button type="button" class="pedidos-status-tab" data-estado="payment">
          <i data-lucide="wallet"></i>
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

  <div class="pedido-modal-backdrop" id="modalDetalle">
    <div class="pedido-modal-card">
      <div class="pedido-modal-header">
        <h2 class="pedido-modal-title" id="detalleTitulo">Detalle de Orden</h2>
        <button type="button" class="pedido-close-btn" data-cerrar="modalDetalle" aria-label="Cerrar">
          <i data-lucide="x"></i>
        </button>
      </div>
      <div id="detalleContenido"></div>
    </div>
  </div>

  <div class="pedido-modal-backdrop" id="modalNuevaOrden">
    <div class="pedido-modal-card wide">
      <div class="pedido-modal-header">
        <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
          <h2 class="pedido-modal-title" id="builderTitulo">Seleccionar Menú</h2>
          <div class="pedido-stepper">
            <span class="pedido-step-chip active" id="step1Chip">1. Seleccionar Menú</span>
            <i data-lucide="arrow-right"></i>
            <span class="pedido-step-chip" id="step2Chip">2. Resumen de Orden</span>
          </div>
        </div>
        <button type="button" class="pedido-close-btn" data-cerrar="modalNuevaOrden" aria-label="Cerrar">
          <i data-lucide="x"></i>
        </button>
      </div>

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
              <i data-lucide="trash-2"></i>
              <span>Limpiar todo</span>
            </button>
          </div>

          <div id="carritoLista"></div>

          <div class="pedido-summary-lines">
            <div class="pedido-summary-line">
              <span>Subtotal</span>
              <span id="cartSubtotal">L 0.00</span>
            </div>
            <div class="pedido-summary-line">
              <span>Impuesto (15%)</span>
              <span id="cartTax">L 0.00</span>
            </div>
            <div class="pedido-summary-line pedido-summary-total">
              <span>Total a pagar</span>
              <span id="cartTotal">L 0.00</span>
            </div>
          </div>

          <div style="margin-top: 14px;">
            <button type="button" class="pedidos-btn pedidos-btn-primary" style="width: 100%;" id="btnIrResumen">
              <span>Continuar al resumen</span>
              <i data-lucide="arrow-right"></i>
            </button>
          </div>
        </aside>
      </div>

      <form id="formNuevaComanda" style="display: none;">
        <div class="pedido-builder-layout">
          <div>
            <h3 style="margin: 0 0 12px; font-size: 1rem;">Platillos en la comanda</h3>
            <div id="resumenItems"></div>

            <div class="pedido-summary-lines" style="max-width: 340px; margin-left: auto;">
              <div class="pedido-summary-line">
                <span>Subtotal</span>
                <span id="resSubtotal">L 0.00</span>
              </div>
              <div class="pedido-summary-line">
                <span>Impuesto (12%)</span>
                <span id="resTax">L 0.00</span>
              </div>
              <div class="pedido-summary-line pedido-summary-total">
                <span>Total</span>
                <span id="resTotal">L 0.00</span>
              </div>
            </div>
          </div>

          <div class="pedido-cart-panel">
            <h3 style="margin: 0 0 12px; font-size: 1rem;">Datos de la mesa y cliente</h3>

            <div class="pedido-meta-grid">
              <div class="pedido-field-group">
                <label for="inputMesa">Número de mesa</label>
                <select id="inputMesa" name="mesa_id" required>
                  <?php foreach ($mesasBd as $mesa): ?>
                    <?php
                      $idMesa = (int) ($mesa['ID_MESA'] ?? 0);
                      $numMesa = trim((string) ($mesa['NUMERO_MESA'] ?? $idMesa));
                      $estadoMesa = strtolower(trim((string) ($mesa['ESTADO'] ?? '')));
                      $estaOcupada = ($estadoMesa === 'ocupada');
                      $etiquetaEstado = $estadoMesa !== '' ? " ({$estadoMesa})" : '';
                    ?>
                    <option
                      value="<?= $idMesa ?>"
                      data-codigo="<?= htmlspecialchars($numMesa, ENT_QUOTES, 'UTF-8') ?>"
                      data-estado="<?= htmlspecialchars($estadoMesa, ENT_QUOTES, 'UTF-8') ?>"
                      <?= $estaOcupada ? 'disabled' : '' ?>
                    >
                      Mesa <?= htmlspecialchars($numMesa, ENT_QUOTES, 'UTF-8') ?><?= htmlspecialchars($etiquetaEstado, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <small id="ayudaMesa" style="color: var(--pedidos-muted); font-size: 0.78rem;"></small>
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
              <button type="button" class="pedidos-btn pedidos-btn-outline" id="btnVolverMenu">
                <i data-lucide="arrow-left"></i>
                <span>Volver al menú</span>
              </button>
              <button
                type="submit"
                class="pedidos-btn pedidos-btn-primary"
                style="flex: 1;"
                id="btnConfirmarComanda"
                <?= empty($mesasBd) ? 'disabled' : '' ?>
              >
                <i data-lucide="send"></i>
                <span>Crear orden y enviar a cocina</span>
              </button>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>

  <script src="/restaurante-app/public/js/pedidos.js"></script>
  <script>
    if (window.lucide) {
      lucide.createIcons();
    }
  </script>
</body>
</html>
