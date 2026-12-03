<?php
declare(strict_types=1);
require_once __DIR__ . '/../../controllers/AuthController.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (isset($_SESSION['usuario'])) {
    header('Location: ../../index.php');
    exit;
}
$auth = new AuthController();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token_login'] ?? '', $token)) {
        $error = 'La solicitud expiró. Recargue la página e inténtelo nuevamente.';
    } else {
        $resultado = $auth->login((string)($_POST['usuario'] ?? ''), (string)($_POST['contrasena'] ?? ''));
        if ($resultado['ok']) {
            header('Location: ../../index.php');
            exit;
        }
        $error = $resultado['mensaje'];
    }
}
$_SESSION['csrf_token_login'] = bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Iniciar sesión | Restaurante</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../../assets/css/login.css" rel="stylesheet">
</head>
<body class="login-page">
<main class="login-card">
    <div class="brand-mark">🍽️</div>
    <p class="eyebrow">SISTEMA DE GESTIÓN</p>
    <h1>Bienvenido</h1>
    <p class="text-secondary mb-4">Ingrese sus credenciales de empleado</p>

    <?php if ($error): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="on">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token_login'], ENT_QUOTES, 'UTF-8') ?>">
        <div class="mb-3">
            <label for="usuario" class="form-label">Usuario</label>
            <input class="form-control form-control-lg" type="text" id="usuario" name="usuario"
                   maxlength="60" autocomplete="username" required autofocus>
        </div>
        <div class="mb-4">
            <label for="contrasena" class="form-label">Contraseña</label>
            <input class="form-control form-control-lg" type="password" id="contrasena" name="contrasena"
                   autocomplete="current-password" required>
        </div>
        <button class="btn btn-dark btn-lg w-100" type="submit">Iniciar sesión</button>
    </form>
    <p class="small text-secondary text-center mt-4 mb-0">Acceso exclusivo para personal autorizado</p>
</main>
</body>
</html>
