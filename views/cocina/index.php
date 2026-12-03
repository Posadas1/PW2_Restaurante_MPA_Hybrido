
<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['usuario'])) {
    header('Location: ../auth/login.php');
    exit;
}

$rol = mb_strtolower(trim((string) $_SESSION['usuario']['rol']), 'UTF-8');

if (!in_array($rol, ['cocinero', 'administrador'], true)) {
    http_response_code(403);
    exit('No tiene permiso para acceder al módulo de cocina.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../../controllers/CocinaController.php';

$cocina = new CocinaController();

$mensaje = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Solicitud no válida. Recargue la página.';
    } else {
        $id = filter_input(INPUT_POST, 'id_detalle', FILTER_VALIDATE_INT);
        $estado = (string) ($_POST['estado'] ?? '');

        if ($id && $cocina->actualizar($id, $estado)) {
            $mensaje = 'Estado del platillo actualizado correctamente.';
        } else {
            $error = 'No se pudo actualizar el estado del platillo.';
        }
    }
}

try {
    $pedidos = $cocina->obtenerPedidos();
    $agrupados = [];

    foreach ($pedidos as $fila) {
        $agrupados[$fila['ID_PEDIDO']][] = $fila;
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    $agrupados = [];
    $error = 'Ocurrió un problema al cargar las comandas.';
}

function h($valor): string {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cocina | Restaurante</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/cocina.css" rel="stylesheet">
</head>

<body>

<nav class="navbar navbar-dark bg-dark px-3">
    <span class="navbar-brand">🍽️ Restaurante / Cocina</span>

    <div class="text-white small">
        <?= h($_SESSION['usuario']['nombre']) ?>
        ·
        <?= h($_SESSION['usuario']['rol']) ?>

        <a class="btn btn-outline-light btn-sm ms-3" href="../../logout.php">
            Cerrar sesión
        </a>
    </div>
</nav>

<main class="container py-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Comandas de cocina</h1>
            <p class="text-secondary mb-1">Pedidos enviados para preparación</p>
            <small class="text-secondary">
                Hora actual: <span id="reloj-cocina"></span>
            </small>
        </div>

        <button type="button" id="btn-actualizar" class="btn btn-outline-secondary">
            ↻ Actualizar pedidos
        </button>
    </div>

    <?php if ($mensaje): ?>
        <div class="alert alert-success">
            <?= h($mensaje) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= h($error) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($agrupados)): ?>

        <div class="empty-state">
            <div class="fs-1">🍳</div>
            <h2 class="h5">No hay pedidos pendientes</h2>
            <p class="text-secondary mb-0">
                Cuando un mesero envíe una comanda, aparecerá aquí.
            </p>
        </div>

    <?php else: ?>

        <div class="row g-4">

            <?php foreach ($agrupados as $idPedido => $items): ?>

                <?php $primero = $items[0]; ?>

                <div class="col-12 col-lg-6">

                    <section class="order-card">

                        <header class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <span class="text-secondary small">
                                    COMANDA #<?= h($idPedido) ?>
                                </span>

                                <h2 class="h4 mb-0">
                                    Mesa <?= h($primero['NUMERO_MESA']) ?>
                                </h2>
                            </div>

                            <span class="badge text-bg-warning">
                                En cocina
                            </span>
                        </header>

                        <p class="small text-secondary">
                            Mesero: <?= h($primero['MESERO']) ?>
                            ·
                            <?= h($primero['CREADO_EN']) ?>
                        </p>

                        <?php foreach ($items as $item): ?>

                            <div class="dish-row">

                                <div class="flex-grow-1">

                                    <div class="fw-semibold">
                                        <?= h($item['CANTIDAD']) ?>
                                        ×
                                        <?= h($item['PLATILLO']) ?>
                                    </div>

                                    <?php if (!empty($item['OBSERVACIONES'])): ?>
                                        <div class="small text-secondary">
                                            Nota: <?= h($item['OBSERVACIONES']) ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="small mt-1">
                                        Estado:
                                        <strong>
                                            <?= h(str_replace('_', ' ', $item['ESTADO_COCINA'])) ?>
                                        </strong>
                                    </div>

                                </div>

                                <div class="ms-2">

                                    <?php if ($item['ESTADO_COCINA'] === 'pendiente'): ?>

                                        <form method="POST" class="form-estado">

                                            <input type="hidden" name="csrf_token"
                                                value="<?= h($_SESSION['csrf_token']) ?>">

                                            <input type="hidden" name="id_detalle"
                                                value="<?= h($item['ID_DETALLE']) ?>">

                                            <input type="hidden" name="estado"
                                                value="en_preparacion">

                                            <button type="submit" class="btn btn-primary btn-sm">
                                                Preparar
                                            </button>

                                        </form>

                                    <?php elseif ($item['ESTADO_COCINA'] === 'en_preparacion'): ?>

                                        <form method="POST" class="form-estado">

                                            <input type="hidden" name="csrf_token"
                                                value="<?= h($_SESSION['csrf_token']) ?>">

                                            <input type="hidden" name="id_detalle"
                                                value="<?= h($item['ID_DETALLE']) ?>">

                                            <input type="hidden" name="estado"
                                                value="listo">

                                            <button type="submit" class="btn btn-success btn-sm">
                                                Marcar listo
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="badge text-bg-success">
                                            ✓ Listo
                                        </span>

                                    <?php endif; ?>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </section>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<script src="../../assets/js/cocina.js"></script>

</body>
</html>
