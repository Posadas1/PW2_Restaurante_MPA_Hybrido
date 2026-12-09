<?php

declare(strict_types=1);

require_once __DIR__ . '/app/helpers/auth_helper.php';

$moduloParam = $_GET['modulo'] ?? null;

if ($moduloParam === 'logout') {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $p['path'],
            $p['domain'],
            (bool)$p['secure'],
            (bool)$p['httponly']
        );
    }
    session_destroy();
    header('Location: /restaurante-app/views/auth/login.php');
    exit;
}

if (usuarioActual() === null) {
    header('Location: /restaurante-app/views/auth/login.php');
    exit;
}

$modulo = ($moduloParam === null || $moduloParam === '')
    ? (rolActual() === 'cocinero' ? 'cocina' : 'dashboard')
    : (string)$moduloParam;

if ($modulo === 'panel') {
    $modulo = 'dashboard';
}

exigirModulo($modulo);

if ($modulo === 'dashboard') {
    require_once __DIR__ . '/app/controllers/DashboardController.php';
    $controller = new DashboardController();
    if (($_GET['accion'] ?? '') === 'resumen') {
        $controller->resumenJson();
    }
    $controller->index();
    exit;
}

if ($modulo === 'menu') {
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/app/models/MenuModel.php';
    require_once __DIR__ . '/app/controllers/MenuController.php';

    $conexion = Database::getConnection();
    $modelo = new MenuModel($conexion);
    $controlador = new MenuController($modelo);
    $controlador->manejar();
    exit;
}

if ($modulo === 'pedidos') {
    require_once __DIR__ . '/views/pedidos/comanda.php';
    exit;
}

if ($modulo === 'mesas') {
    require_once __DIR__ . '/app/controllers/MesaController.php';
    (new MesaController())->manejar();
    exit;
}

if ($modulo === 'cocina') {
    require_once __DIR__ . '/views/cocina/index.php';
    exit;
}

if ($modulo === 'caja') {
    $seccionActiva = 'caja';
    $tituloPagina = 'Caja - Gestión de Restaurante';
    require_once __DIR__ . '/views/caja/index.php';
    exit;
}

if ($modulo === 'facturacion') {
    $seccionActiva = 'facturacion';
    $tituloPagina = 'Facturación - Gestión de Restaurante';
    require_once __DIR__ . '/views/facturacion/cobro.php';
    exit;
}

http_response_code(404);
echo 'Módulo no encontrado: ' . htmlspecialchars($modulo, ENT_QUOTES, 'UTF-8');