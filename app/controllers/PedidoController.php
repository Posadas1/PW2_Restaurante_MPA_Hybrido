<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/PedidoModel.php';
require_once __DIR__ . '/../models/MenuModel.php';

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
        if ($action === 'menu') {
            $menuModel = new MenuModel(Database::getConnection());
            $idCategoria = isset($_GET['categoria_id']) && (int) $_GET['categoria_id'] > 0
                ? (int) $_GET['categoria_id']
                : null;
            $busqueda = isset($_GET['busqueda']) ? trim((string) $_GET['busqueda']) : null;

            $categorias = $menuModel->listarCategorias(true);
            $platillos = $menuModel->listarPlatillos($idCategoria, $busqueda);

            responderJson([
                'ok'         => true,
                'categorias' => $categorias,
                'platillos'  => $platillos,
            ]);
        }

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
        $sesionUsuario = $_SESSION['usuario'] ?? [];
        $idSesion = (int) (
            (is_array($sesionUsuario) ? ($sesionUsuario['id'] ?? $sesionUsuario['ID_USUARIO'] ?? 0) : 0)
            ?: ($_SESSION['usuario_id'] ?? $_SESSION['ID_USUARIO'] ?? 0)
        );
        $idMesero = $idSesion > 0
            ? $idSesion
            : (int) ($input['mesero_id'] ?? 0);

        if ($idMesero <= 0) {
            responderJson(['ok' => false, 'mensaje' => 'No se pudo identificar al usuario en sesión.'], 401);
        }

        $items = $input['items'] ?? [];
        $tipoServicio = trim((string) ($input['tipo_servicio'] ?? 'dine_in'));

        if ($idMesa <= 0) {
            responderJson(['ok' => false, 'mensaje' => 'Selecciona una mesa válida.'], 422);
        }

        if ($tipoServicio === 'dine_in' && $model->mesaEstaOcupada($idMesa)) {
            $pedidoActivo = $model->obtenerPedidoActivoPorMesa($idMesa);
            responderJson([
                'ok'               => false,
                'pedido_activo_id' => $pedidoActivo ? (int) $pedidoActivo['ID_PEDIDO'] : null,
                'mensaje'          => 'Esta mesa ya está ocupada. Agrega platillos al pedido activo en lugar de crear uno nuevo.',
            ], 409);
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
        if ($tipoServicio !== '') {
            $notasPartes[] = 'Servicio: ' . $tipoServicio;
        }

        $idCreado = $model->crearPedido([
            'id_mesa'         => $idMesa,
            'id_mesero'       => $idMesero,
            'estado'          => 'en_cocina',
            'estado_mesa'     => $tipoServicio === 'dine_in' ? 'ocupada' : null,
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

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'agregar_items') {
        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput ?: '', true);

        if (!is_array($input)) {
            responderJson(['ok' => false], 400);
        }

        $idPedido = (int) ($input['pedido_id'] ?? 0);
        $items = $input['items'] ?? [];

        if ($idPedido <= 0 || !is_array($items) || count($items) === 0) {
            responderJson(['ok' => false], 422);
        }

        foreach ($items as $item) {
            $platilloId = (int) ($item['platillo_id'] ?? 0);
            $cantidad = (int) ($item['cantidad'] ?? 0);
            $precio = (float) ($item['precio_unitario'] ?? -1);

            if ($platilloId <= 0 || $cantidad <= 0 || $precio < 0) {
                responderJson(['ok' => false], 422);
            }
        }

        $model->agregarItemsPedido($idPedido, $items);

        responderJson([
            'ok' => true,
            'id' => $idPedido,
        ], 200);
    }

    responderJson(['ok' => false, 'mensaje' => 'Acción o método no permitido.'], 405);
} catch (Throwable $e) {
    responderJson([
        'ok'      => false,
        'mensaje' => 'Error en el servidor al procesar la comanda.',
        'detalle' => $e->getMessage(),
    ], 500);
}