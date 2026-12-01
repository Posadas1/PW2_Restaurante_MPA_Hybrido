<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$usuarioNombre = $_SESSION['usuario_nombre'] ?? 'Invitado';
$usuarioRol = $_SESSION['usuario_rol'] ?? 'Mesero';
$seccionActiva = $seccionActiva ?? 'panel';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($tituloPagina ?? 'Gestión de Restaurante') ?></title>
  <link rel="stylesheet" href="/restaurante-app/public/css/style.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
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
      <a href="/restaurante-app/index.php?modulo=menu" class="nav-pill <?= $seccionActiva === 'menu' ? 'active' : '' ?>">
        <span class="nav-icon"><i data-lucide="book-open"></i></span>
        <span>Menú</span>
      </a>
    </nav>

    <div class="topbar-user">
      <div class="user-badge">
        <div>
          <span class="user-name"><?= htmlspecialchars($usuarioNombre) ?></span>
          <span class="user-role"><?= htmlspecialchars($usuarioRol) ?></span>
        </div>
      </div>
    </div>

    <script>
      if (window.lucide) {
        lucide.createIcons();
      }
    </script>
  </header>