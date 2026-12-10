<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../app/helpers/auth_helper.php';

$sesionUsuario = $_SESSION['usuario'] ?? [];
$usuarioNombre = (string)($sesionUsuario['nombre'] ?? $_SESSION['usuario_nombre'] ?? 'Invitado');
$usuarioRol = (string)($sesionUsuario['rol'] ?? $_SESSION['usuario_rol'] ?? 'Mesero');
$seccionActiva = $seccionActiva ?? 'panel';

$marcaDestino = puedeAccederModulo('dashboard')
    ? '/restaurante-app/index.php?modulo=dashboard'
    : rutaInicioPorRol($usuarioRol);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($tituloPagina ?? 'Gestión de Restaurante', ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="/restaurante-app/public/css/style.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
  <header class="topbar">
    <a href="<?= htmlspecialchars($marcaDestino, ENT_QUOTES, 'UTF-8') ?>" class="topbar-brand">
      <span>RestauranteApp</span>
    </a>

    <nav class="nav-pills" aria-label="Navegación principal">
      <?php if (puedeAccederModulo('dashboard')): ?>
        <a href="/restaurante-app/index.php?modulo=dashboard" class="nav-pill <?= $seccionActiva === 'panel' ? 'active' : '' ?>">
          <span class="nav-icon"><i data-lucide="layout-dashboard"></i></span>
          <span>Panel</span>
        </a>
      <?php endif; ?>

      <?php if (puedeAccederModulo('pedidos')): ?>
        <a href="/restaurante-app/index.php?modulo=pedidos" class="nav-pill <?= $seccionActiva === 'pedidos' ? 'active' : '' ?>">
          <span class="nav-icon"><i data-lucide="clipboard-list"></i></span>
          <span>Ordenes</span>
        </a>
      <?php endif; ?>

      <?php if (puedeAccederModulo('mesas')): ?>
        <a href="/restaurante-app/index.php?modulo=mesas" class="nav-pill <?= $seccionActiva === 'mesas' ? 'active' : '' ?>">
          <span class="nav-icon"><i data-lucide="armchair"></i></span>
          <span>Mesas</span>
        </a>
      <?php endif; ?>

      <?php if (puedeAccederModulo('cocina')): ?>
        <a href="/restaurante-app/index.php?modulo=cocina" class="nav-pill <?= $seccionActiva === 'cocina' ? 'active' : '' ?>">
          <span class="nav-icon"><i data-lucide="chef-hat"></i></span>
          <span>Cocina</span>
        </a>
      <?php endif; ?>

      <?php if (puedeAccederModulo('menu')): ?>
        <a href="/restaurante-app/index.php?modulo=menu" class="nav-pill <?= $seccionActiva === 'menu' ? 'active' : '' ?>">
          <span class="nav-icon"><i data-lucide="book-open"></i></span>
          <span>Menú</span>
        </a>
      <?php endif; ?>

      <?php if (puedeAccederModulo('caja')): ?>
        <a href="/restaurante-app/index.php?modulo=caja" class="nav-pill <?= $seccionActiva === 'caja' ? 'active' : '' ?>">
          <span class="nav-icon"><i data-lucide="wallet"></i></span>
          <span>Caja</span>
        </a>
      <?php endif; ?>
      <?php if (puedeAccederModulo('facturacion')): ?>
        <a href="/restaurante-app/index.php?modulo=facturacion" class="nav-pill <?= $seccionActiva === 'facturacion' ? 'active' : '' ?>">
          <span class="nav-icon"><i data-lucide="receipt-text"></i></span>
          <span>Facturación</span>
        </a>
      <?php endif; ?>
    </nav>

    <div class="topbar-user">
      <div class="user-badge">
        <div>
          <span class="user-name"><?= htmlspecialchars($usuarioNombre, ENT_QUOTES, 'UTF-8') ?></span>
          <span class="user-role"><?= htmlspecialchars($usuarioRol, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
      </div>
      <a href="/restaurante-app/index.php?modulo=logout" class="nav-pill" title="Cerrar sesión">
        <span class="nav-icon"><i data-lucide="log-out"></i></span>
        <span>Salir</span>
      </a>
    </div>

    <script>
      if (window.lucide) {
        lucide.createIcons();
      }
    </script>
  </header>