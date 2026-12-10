<?php

declare(strict_types=1);

function iniciarSesionSegura(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function usuarioActual(): ?array
{
    iniciarSesionSegura();
    return isset($_SESSION['usuario']) && is_array($_SESSION['usuario'])
        ? $_SESSION['usuario']
        : null;
}

function rolActual(): string
{
    $usuario = usuarioActual();
    return strtolower(trim((string)($usuario['rol'] ?? '')));
}

function rutaInicioPorRol(string $rol): string
{
    return match (strtolower(trim($rol))) {
        'cocinero' => '/restaurante-app/index.php?modulo=cocina',
        default => '/restaurante-app/index.php?modulo=dashboard',
    };
}

function mapaPermisosModulos(): array
{
    $operativos = ['administrador', 'admin', 'gerente', 'mesero', 'cajero'];

    return [
        'dashboard' => $operativos,
        'panel' => $operativos,
        'pedidos' => $operativos,
        'mesas' => $operativos,
        'cocina' => ['administrador', 'admin', 'gerente', 'cocinero', 'mesero'],
        'menu' => ['administrador', 'admin', 'gerente'],
        'caja' => ['administrador', 'admin', 'gerente', 'cajero'],
        'facturacion' => ['administrador', 'admin', 'gerente', 'cajero'],
    ];
}

function puedeAccederModulo(string $modulo): bool
{
    $rol = rolActual();
    if ($rol === '') {
        return false;
    }

    $mapa = mapaPermisosModulos();
    $permitidos = $mapa[strtolower(trim($modulo))] ?? [];
    return in_array($rol, $permitidos, true);
}

function exigirAutenticacion(): void
{
    if (usuarioActual() === null) {
        header('Location: /restaurante-app/views/auth/login.php');
        exit;
    }
}

function exigirModulo(string $modulo): void
{
    exigirAutenticacion();
    if (!puedeAccederModulo($modulo)) {
        http_response_code(403);
        echo 'No tienes permiso para acceder a este módulo.';
        exit;
    }
}