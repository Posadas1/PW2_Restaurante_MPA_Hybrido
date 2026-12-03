<?php
$modulo = $_GET['modulo'] ?? 'dashboard';

if ($modulo === 'dashboard') {
    require_once __DIR__ . '/views/dashboard/index.php';
    exit;
}

if ($modulo === 'menu') {
    require_once __DIR__ . '/views/menu/index.php';
    exit;
}

http_response_code(404);
echo 'Módulo en desarrollo: ' . htmlspecialchars($modulo);