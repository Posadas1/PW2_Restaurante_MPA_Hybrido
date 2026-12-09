<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/controllers/AuthController.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (isset($_SESSION['usuario'])) {
    header('Location: /restaurante-app/index.php');
    exit;
}

$auth = new AuthController();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token_login'] ?? '', $token)) {
        $error = 'La solicitud expiró. Recargue la página e inténtelo nuevamente.';
    } else {
        $resultado = $auth->login(
            (string)($_POST['usuario'] ?? ''),
            (string)($_POST['contrasena'] ?? '')
        );
        if ($resultado['ok']) {
            header('Location: /restaurante-app/index.php');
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
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Iniciar sesión | RestauranteApp</title>
  <link rel="stylesheet" href="/restaurante-app/public/css/style.css">
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
  <main class="auth-shell">
    <section class="auth-card" aria-label="Inicio de sesión">
      <div class="auth-brand">
        <span class="auth-icon-box">
          <i data-lucide="utensils"></i>
        </span>
        <span>RestauranteApp</span>
      </div>

      <h1 class="auth-title">Bienvenido</h1>
      <p class="auth-subtitle">Ingrese sus credenciales de empleado</p>

      <?php if ($error): ?>
        <div class="auth-alert" role="alert">
          <i data-lucide="alert-circle"></i>
          <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
      <?php endif; ?>

      <form method="post" autocomplete="on">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token_login'], ENT_QUOTES, 'UTF-8') ?>">

        <div class="auth-field">
          <label for="usuario" class="auth-label">Usuario</label>
          <div class="auth-input-wrap">
            <span class="auth-input-icon">
              <i data-lucide="user"></i>
            </span>
            <input class="auth-input" type="text" id="usuario" name="usuario" maxlength="60" autocomplete="username" required autofocus>
          </div>
        </div>

        <div class="auth-field">
          <label for="contrasena" class="auth-label">Contraseña</label>
          <div class="auth-input-wrap">
            <span class="auth-input-icon">
              <i data-lucide="lock"></i>
            </span>
            <input class="auth-input" type="password" id="contrasena" name="contrasena" autocomplete="current-password" required>
          </div>
        </div>

        <button class="auth-submit" type="submit">
          <i data-lucide="log-in"></i>
          <span>Iniciar sesión</span>
        </button>
      </form>

      <p class="auth-footer">Acceso exclusivo para personal autorizado</p>
    </section>
  </main>

  <script>
    if (window.lucide) {
      lucide.createIcons();
    }
  </script>
</body>
</html>