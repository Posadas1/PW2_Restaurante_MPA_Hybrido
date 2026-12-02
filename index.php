<?php
$modulo = $_GET['modulo'] ?? 'dashboard';

if ($modulo === 'dashboard') {
    require_once __DIR__ . '/views/dashboard/index.php';
    exit;
}

if ($modulo === 'pedidos') {
    require_once __DIR__ . '/views/pedidos/comanda.php';
    exit;
}

http_response_code(404);
echo 'Modulo en desarrollo: ' . htmlspecialchars($modulo);