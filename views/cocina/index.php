<?php
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$baseUrl = rtrim(dirname($scriptName), '/');
if ($baseUrl === '' || $baseUrl === '.') {
    $baseUrl = '/restaurante-app';
}

$apiBaseCocina = $baseUrl . '/app/controllers/CocinaController.php';
$cssCocinaUrl = $baseUrl . '/public/css/cocina.css';
$jsCocinaUrl = $baseUrl . '/public/js/cocina.js';

require_once __DIR__ . '/../layouts/header.php';
?>
<link rel="stylesheet" href="<?= htmlspecialchars($cssCocinaUrl, ENT_QUOTES, 'UTF-8') ?>">

<div id="appCocina" class="cocina-wrapper" data-api-base="<?= htmlspecialchars($apiBaseCocina, ENT_QUOTES, 'UTF-8') ?>">
  <!-- mismo contenido de cocina -->
</div>

<script src="<?= htmlspecialchars($jsCocinaUrl, ENT_QUOTES, 'UTF-8') ?>"></script>
<?php
require_once __DIR__ . '/../layouts/footer.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cocina (KDS) • RestauranteApp</title>
  <link rel="stylesheet" href="<?= htmlspecialchars($cssCocinaUrl, ENT_QUOTES, 'UTF-8') ?>">
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
  <div id="appCocina" class="cocina-wrapper" data-api-base="<?= htmlspecialchars($apiBaseCocina, ENT_QUOTES, 'UTF-8') ?>">
    <div id="toastCocina" class="cocina-toast" style="display: none;"></div>

    <div class="cocina-header">
      <div>
        <h2 class="cocina-title">Monitor de Cocina (KDS)</h2>
        <p class="cocina-subtitle">Gestiona el avance de platillos y marca las comandas listas para servir.</p>
      </div>

      <div class="cocina-header-actions">
        <div class="cocina-tabs" role="tablist">
          <button type="button" class="cocina-tab active" data-filtro="todos">
            Todas <span id="kdsCountTodos" class="cocina-badge-num">0</span>
          </button>
          <button type="button" class="cocina-tab" data-filtro="en_cocina">
            En cocina <span id="kdsCountCocina" class="cocina-badge-num">0</span>
          </button>
          <button type="button" class="cocina-tab" data-filtro="abierto">
            Nuevas <span id="kdsCountAbierto" class="cocina-badge-num">0</span>
          </button>
          <button type="button" class="cocina-tab" data-filtro="listo">
            Listas <span id="kdsCountListo" class="cocina-badge-num">0</span>
          </button>
        </div>

        <button type="button" id="btnRefrescarCocina" class="cocina-btn cocina-btn-outline">
          <i data-lucide="refresh-cw"></i>
          <span>Actualizar</span>
        </button>
      </div>
    </div>

    <div id="cocinaGrid" class="cocina-grid"></div>
  </div>

  <script src="<?= htmlspecialchars($jsCocinaUrl, ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>