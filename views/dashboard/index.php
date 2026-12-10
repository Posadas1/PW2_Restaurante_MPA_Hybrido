<?php
$tituloPagina = 'Panel Principal - Restaurante';
$seccionActiva = 'panel';

$nombreSaludo = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Ricardo', ENT_QUOTES, 'UTF-8');
$ingresosTotales = $datosPanel['ingresos_totales'] ?? 0;
$enPreparacion = $datosPanel['en_preparacion'] ?? [];
$listosParaServir = $datosPanel['listos_para_servir'] ?? 0;
$completados = $datosPanel['completados'] ?? 0;
$porCobrar = $datosPanel['por_cobrar'] ?? [];
$mesasDisponibles = $datosPanel['mesas_disponibles'] ?? [];
$platillosAgotados = $datosPanel['platillos_agotados'] ?? [];

$footerLayout = __DIR__ . '/../layouts/footer.php';

require_once __DIR__ . '/../layouts/header.php';
?>

<main class="page-container">
  <section class="dashboard-header">
    <div class="dashboard-greeting">
      <h1>¡Hola, <?= $nombreSaludo ?>!</h1>
      <p>Brinda el mejor servicio a tus clientes, ¡mucho éxito en el turno!</p>
    </div>

    <div class="dashboard-actions">
      <div class="clock-box">
        <span id="reloj-actual" class="clock-time">--:--:--</span>
        <span id="fecha-actual" class="clock-date">Cargando fecha...</span>
      </div>
      <a href="/restaurante-app/index.php?modulo=pedidos&accion=crear" class="btn-primary">
        <i data-lucide="plus"></i>
        <span>Nueva Orden</span>
      </a>
    </div>
  </section>

  <div class="dashboard-grid">
    <div class="main-column">
      <section class="kpi-grid" aria-label="Indicadores del día">
        <article class="kpi-card">
          <div class="kpi-top">
            <span class="kpi-title">Ingresos totales</span>
            <span class="kpi-icon"><i data-lucide="credit-card"></i></span>
          </div>
          <div class="kpi-value" id="kpi-ingresos">L <?= number_format((float)$ingresosTotales, 2) ?></div>
        </article>

        <article class="kpi-card">
          <div class="kpi-top">
            <span class="kpi-title">En preparación</span>
            <span class="kpi-icon"><i data-lucide="timer"></i></span>
          </div>
          <div class="kpi-value" id="kpi-preparacion"><?= count($enPreparacion) ?></div>
        </article>

        <article class="kpi-card">
          <div class="kpi-top">
            <span class="kpi-title">Listos para servir</span>
            <span class="kpi-icon"><i data-lucide="check"></i></span>
          </div>
          <div class="kpi-value" id="kpi-listos"><?= (int)$listosParaServir ?></div>
        </article>

        <article class="kpi-card">
          <div class="kpi-top">
            <span class="kpi-title">Completados</span>
            <span class="kpi-icon"><i data-lucide="file-check"></i></span>
          </div>
          <div class="kpi-value" id="kpi-completados"><?= (int)$completados ?></div>
        </article>
      </section>

      <section class="orders-split">
        <article class="panel-card">
          <div class="panel-header">
            <h2 class="panel-title">En preparación</h2>
          </div>

          <?php if (empty($enPreparacion)): ?>
            <div class="empty-state">
              <div class="empty-icon"><i data-lucide="file-text"></i></div>
              <strong>No hay órdenes en preparación</strong>
              <span>Cuando se cree una orden, aparecerá aquí la más reciente.</span>
            </div>
          <?php else: ?>
            <div id="lista-en-preparacion" class="dashboard-list">
              <?php foreach ($enPreparacion as $orden): ?>
                <?php
                  $idPedido = (int)($orden['ID_PEDIDO'] ?? 0);
                  $mesaTexto = !empty($orden['NUMERO_MESA'])
                      ? 'Mesa ' . htmlspecialchars((string)$orden['NUMERO_MESA'], ENT_QUOTES, 'UTF-8')
                      : 'En local';
                  $itemsCount = (int)($orden['total_items'] ?? 0);
                ?>
                <div class="dashboard-list-item">
                  <div class="dashboard-item-info">
                    <strong>ORD-<?= $idPedido ?></strong>
                    <span>• <?= $mesaTexto ?></span>
                    <small>(<?= $itemsCount ?> ítem<?= $itemsCount === 1 ? '' : 's' ?>)</small>
                  </div>
                  <a href="/restaurante-app/index.php?modulo=cocina" class="btn-link">Ver en cocina</a>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </article>

        <article class="panel-card">
          <div class="panel-header">
            <h2 class="panel-title">Por cobrar</h2>
          </div>

          <?php if (empty($porCobrar)): ?>
            <div class="empty-state">
              <div class="empty-icon"><i data-lucide="file-text"></i></div>
              <strong>No hay pedidos por cobrar</strong>
              <span>Los pedidos en estado por cobrar aparecerán en este panel.</span>
            </div>
          <?php else: ?>
            <div id="lista-por-cobrar" class="dash-orders-list">
              <?php foreach ($porCobrar as $orden): ?>
                <?php
                  $idPedido = (int)($orden['ID_PEDIDO'] ?? 0);
                  $tipoServicio = htmlspecialchars((string)($orden['TIPO_SERVICIO'] ?? 'En local'), ENT_QUOTES, 'UTF-8');
                  $mesaCodigo = htmlspecialchars((string)($orden['NUMERO_MESA'] ?? '—'), ENT_QUOTES, 'UTF-8');
                  $clienteNombre = htmlspecialchars((string)($orden['CLIENTE_NOMBRE'] ?? $orden['NOMBRE_CLIENTE'] ?? 'Cliente'), ENT_QUOTES, 'UTF-8');
                  $fechaRaw = (string)($orden['CREADO_EN'] ?? '');
                  $fechaFormateada = $fechaRaw !== '' ? date('D, d M h:i A', strtotime($fechaRaw)) : '';
                  $itemsCount = (int)($orden['total_items'] ?? 0);
                  $monto = number_format((float)($orden['total_monto'] ?? 0), 2);
                ?>
                <article class="dash-order-card">
                  <div class="dash-order-top">
                    <span class="dash-order-code">ORD-<?= $idPedido ?> <span>/ <?= $tipoServicio ?></span></span>
                    <span class="dash-order-date"><?= htmlspecialchars($fechaFormateada, ENT_QUOTES, 'UTF-8') ?></span>
                  </div>

                  <div class="dash-order-customer">
                    <span class="dash-table-badge"><?= $mesaCodigo ?></span>
                    <div class="dash-customer-meta">
                      <small>Cliente</small>
                      <strong><?= $clienteNombre ?></strong>
                    </div>
                  </div>

                  <div class="dash-order-footer">
                    <span class="dash-status-tag">✓ Por cobrar • L <?= $monto ?></span>
                    <a href="/restaurante-app/index.php?modulo=pedidos&pedido=<?= $idPedido ?>" class="dash-order-link">
                      <?= $itemsCount ?> Ítem<?= $itemsCount === 1 ? '' : 's' ?> →
                    </a>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
            <div class="dash-card-bottom-link">
              <a href="/restaurante-app/index.php?modulo=pedidos">Ver todas las órdenes &gt;</a>
            </div>
          <?php endif; ?>
        </article>
      </section>
    </div>

    <aside class="side-column">
      <section class="panel-card">
        <div class="panel-header">
          <h2 class="panel-title">Mesas disponibles</h2>
        </div>

        <div class="tables-header">
          <span>Número de mesa</span>
          <span>Capacidad</span>
        </div>

        <?php if (empty($mesasDisponibles)): ?>
          <div class="empty-state compact">
            <div class="empty-icon"><i data-lucide="armchair"></i></div>
            <strong>No hay mesas disponibles</strong>
            <span>Todas las mesas están ocupadas o inactivas.</span>
          </div>
        <?php else: ?>
          <div id="lista-mesas-disponibles">
            <?php foreach ($mesasDisponibles as $mesa): ?>
              <div class="table-row">
                <span class="table-code"><?= htmlspecialchars((string)($mesa['codigo'] ?? $mesa['NUMERO_MESA'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="table-cap"><strong><?= (int)($mesa['capacidad'] ?? $mesa['CAPACIDAD'] ?? 0) ?></strong> Personas</span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <section class="panel-card">
        <div class="panel-header">
          <h2 class="panel-title">Agotados</h2>
        </div>

        <?php if (empty($platillosAgotados)): ?>
          <div class="empty-state compact">
            <div class="empty-icon"><i data-lucide="package"></i></div>
            <strong>No hay platillos agotados</strong>
            <span>Los platillos sin stock aparecerán aquí.</span>
          </div>
        <?php else: ?>
          <div id="lista-agotados" class="dash-stock-list">
            <?php foreach ($platillosAgotados as $platillo): ?>
              <?php
                $nombrePlatillo = htmlspecialchars((string)($platillo['NOMBRE'] ?? 'Platillo'), ENT_QUOTES, 'UTF-8');
                $imagenUrl = htmlspecialchars((string)($platillo['IMAGEN_URL'] ?? ''), ENT_QUOTES, 'UTF-8');
              ?>
              <div class="dash-stock-item">
                <?php if ($imagenUrl !== ''): ?>
                  <img src="<?= $imagenUrl ?>" alt="<?= $nombrePlatillo ?>" class="dash-stock-thumb">
                <?php else: ?>
                  <div class="dash-stock-thumb dash-stock-placeholder">
                    <i data-lucide="utensils"></i>
                  </div>
                <?php endif; ?>
                <strong class="dash-stock-name"><?= $nombrePlatillo ?></strong>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </aside>
  </div>
</main>

<script>
  $(function () {
    if (window.lucide) {
      lucide.createIcons();
    }

    function actualizarReloj() {
      const ahora = new Date();
      $('#reloj-actual').text(ahora.toLocaleTimeString('es-HN', { hour12: false }));
      $('#fecha-actual').text(
        ahora.toLocaleDateString('es-ES', {
          weekday: 'short',
          day: 'numeric',
          month: 'long',
          year: 'numeric'
        })
      );
    }

    actualizarReloj();
    setInterval(actualizarReloj, 1000);
  });
</script>

<?php
if (is_file($footerLayout)) {
    require_once $footerLayout;
} else {
    echo "</body>\n</html>";
}
?>