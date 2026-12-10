<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/CocinaModel.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function responderJsonCocina(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $model = new CocinaModel();
    $action = $_GET['action'] ?? 'listar';

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'listar') {
        $estado = isset($_GET['estado']) ? trim((string) $_GET['estado']) : 'todos';
        $comandas = $model->obtenerComandasActivas($estado);

        responderJsonCocina([
            'ok'       => true,
            'comandas' => $comandas,
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'cambiar_estado_item') {
        $raw = file_get_contents('php://input');
        $input = json_decode($raw ?: '', true);

        if (!is_array($input)) {
            responderJsonCocina(['ok' => false, 'mensaje' => 'JSON inválido en la petición.'], 400);
        }

        $idDetalle = (int) ($input['detalle_id'] ?? 0);
        $estadoCocina = trim((string) ($input['estado_cocina'] ?? ''));
        $permitidos = ['pendiente', 'en_preparacion', 'listo'];

        if ($idDetalle <= 0 || !in_array($estadoCocina, $permitidos, true)) {
            responderJsonCocina(['ok' => false, 'mensaje' => 'Datos de estado inválidos.'], 422);
        }

        $resultado = $model->actualizarEstadoItem($idDetalle, $estadoCocina);

        responderJsonCocina([
            'ok'        => true,
            'resultado' => $resultado,
            'mensaje'   => 'Estado del platillo actualizado.',
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'marcar_lista') {
        $raw = file_get_contents('php://input');
        $input = json_decode($raw ?: '', true);

        if (!is_array($input)) {
            responderJsonCocina(['ok' => false, 'mensaje' => 'JSON inválido en la petición.'], 400);
        }

        $idPedido = (int) ($input['pedido_id'] ?? 0);
        if ($idPedido <= 0) {
            responderJsonCocina(['ok' => false, 'mensaje' => 'ID de pedido inválido.'], 422);
        }

        $model->marcarOrdenLista($idPedido);

        responderJsonCocina([
            'ok'      => true,
            'id'      => $idPedido,
            'mensaje' => 'Comanda marcada como lista para servir.',
        ]);
    }

    responderJsonCocina(['ok' => false, 'mensaje' => 'Acción o método no permitido.'], 405);
} catch (Throwable $e) {
    responderJsonCocina([
        'ok'      => false,
        'mensaje' => 'Error en cocina al procesar la solicitud.',
        'detalle' => $e->getMessage(),
    ], 500);
}