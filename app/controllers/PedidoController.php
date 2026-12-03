<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/PedidoModel.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function responderJson(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $model = new PedidoModel();
    $action = $_GET['action'] ?? 'listar';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if ($action === 'detalle') {
            $id = (int) ($_GET['id'] ?? 0);
            if ($id <= 0) {
                responderJson(['ok' => false, 'mensaje' => 'ID de pedido inválido.'], 400);
            }

            $pedido = $model->obtenerDetallePedido($id);
            if (!$pedido) {
                responderJson(['ok' => false, 'mensaje' => 'Pedido no encontrado.'], 404);
            }

            responderJson(['ok' => true, 'pedido' => $pedido]);
        }

        $pedidos = $model->obtenerPedidos();
        responderJson(['ok' => true, 'pedidos' => $pedidos]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'crear') {
        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput ?: '', true);

        if (!is_array($input)) {
            responderJson(['ok' => false, 'mensaje' => 'JSON inválido en la petición.'], 400);
        }

        $idMesa = (int) ($input['mesa_id'] ?? 0);
        $idMesero = (int) (
            $input['mesero_id']
            ?? $_SESSION['usuario_id']
            ?? $_SESSION['ID_USUARIO']
            ?? 1
        );
        $items = $input['items'] ?? [];

        if ($idMesa <= 0) {
            responderJson(['ok' => false, 'mensaje' => 'Selecciona una mesa válida.'], 422);
        }

        if (!is_array($items) || count($items) === 0) {
            responderJson(['ok' => false, 'mensaje' => 'La comanda debe incluir al menos un platillo.'], 422);
        }

        foreach ($items as $item) {
            $platilloId = (int) ($item['platillo_id'] ?? 0);
            $cantidad = (int) ($item['cantidad'] ?? 0);
            $precio = (float) ($item['precio_unitario'] ?? -1);

            if ($platilloId <= 0 || $cantidad <= 0 || $precio < 0) {
                responderJson(['ok' => false, 'mensaje' => 'Datos de platillo inválidos en la comanda.'], 422);
            }
        }

        $notasPartes = [];
        if (!empty($input['cliente_nombre'])) {
            $notasPartes[] = 'Cliente: ' . trim((string) $input['cliente_nombre']);
        }
        if (!empty($input['personas'])) {
            $notasPartes[] = 'Personas: ' . (int) $input['personas'];
        }
        if (!empty($input['tipo_servicio'])) {
            $notasPartes[] = 'Servicio: ' . trim((string) $input['tipo_servicio']);
        }

        $idCreado = $model->crearPedido([
            'id_mesa'         => $idMesa,
            'id_mesero'       => $idMesero,
            'estado'          => 'en_cocina',
            'notas_generales' => count($notasPartes) > 0 ? implode(' | ', $notasPartes) : null,
            'items'           => $items,
        ]);

        responderJson([
            'ok'      => true,
            'id'      => $idCreado,
            'codigo'  => 'ORD-' . $idCreado,
            'mensaje' => 'Comanda guardada correctamente.',
        ], 201);
    }

    responderJson(['ok' => false, 'mensaje' => 'Acción o método no permitido.'], 405);
} catch (Throwable $e) {
    responderJson([
        'ok'      => false,
        'mensaje' => 'Error en el servidor al procesar la comanda.',
        'detalle' => $e->getMessage(),
    ], 500);
}