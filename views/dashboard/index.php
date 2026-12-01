<?php
$tituloPagina = 'Panel Principal - Restaurante';
$seccionActiva = 'panel';

$nombreSaludo = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Ricardo');
$ingresosTotales = $datosPanel['ingresos_totales'] ?? 0;
$enPreparacion = $datosPanel['en_preparacion'] ?? [];
$listosParaServir = $datosPanel['listos_para_servir'] ?? 0;
$completados = $datosPanel['completados'] ?? 0;
$porCobrar = $datosPanel['por_cobrar'] ?? [];
$mesasDisponibles = $datosPanel['mesas_disponibles'] ?? [
    ['codigo' => 'A1', 'capacidad' => 2],
    ['codigo' => 'A2', 'capacidad' => 4],
    ['codigo' => 'A3', 'capacidad' => 2],
    ['codigo' => 'A4', 'capacidad' => 6],
    ['codigo' => 'A5', 'capacidad' => 4],
    ['codigo' => 'A6', 'capacidad' => 2],
    ['codigo' => 'A7', 'capacidad' => 4],
];
$platillosAgotados = $datosPanel['platillos_agotados'] ?? [];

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
          <div class="kpi-value" id="kpi-ingresos">$<?= number_format((float)$ingresosTotales, 0) ?></div>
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
              <strong>No hay Ordenes en preparación</strong>
              <span>Cuando se cree una Ordenes, aparecerá aquí la más reciente.</span>
            </div>
          <?php else: ?>
            <div id="lista-en-preparacion"></div>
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
            <div id="lista-por-cobrar"></div>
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

        <div id="lista-mesas-disponibles">
          <?php foreach ($mesasDisponibles as $mesa): ?>
            <div class="table-row">
              <span class="table-code"><?= htmlspecialchars($mesa['codigo']) ?></span>
              <span class="table-cap"><strong><?= (int)$mesa['capacidad'] ?></strong> Personas</span>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="panel-card">
        <div class="panel-header">
          <h2 class="panel-title">Agotados</h2>
        </div>

        <?php if (empty($platillosAgotados)): ?>
          <div class="empty-state compact">
            <div class="empty-icon"><i data-lucide="package"></i></div>
            <strong>Todo el menú está disponible</strong>
            <span>No hay platillos agotados por el momento.</span>
          </div>
        <?php else: ?>
          <div id="lista-agotados"></div>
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
</body>
</html>