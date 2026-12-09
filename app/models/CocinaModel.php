<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class CocinaModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerComandasActivas(?string $filtroEstado = null): array
    {
        $where = ["p.ESTADO IN ('abierto', 'en_cocina', 'listo')"];
        $params = [];

        if ($filtroEstado !== null && $filtroEstado !== '' && $filtroEstado !== 'todos') {
            $where[] = "p.ESTADO = :estado";
            $params[':estado'] = $filtroEstado;
        }

        $sql = "SELECT
                    p.ID_PEDIDO,
                    p.ID_MESA,
                    p.ID_MESERO,
                    p.ESTADO,
                    p.NOTAS_GENERALES,
                    p.CREADO_EN,
                    p.ACTUALIZADO_EN,
                    m.NUMERO_MESA,
                    u.NOMBRE_COMPLETO AS NOMBRE_MESERO
                FROM pedidos p
                INNER JOIN mesas m ON m.ID_MESA = p.ID_MESA
                INNER JOIN usuarios u ON u.ID_USUARIO = p.ID_MESERO
                WHERE " . implode(' AND ', $where) . "
                ORDER BY
                    CASE p.ESTADO
                        WHEN 'en_cocina' THEN 1
                        WHEN 'abierto' THEN 2
                        WHEN 'listo' THEN 3
                        ELSE 4
                    END,
                    p.ID_PEDIDO ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $pedidos = $stmt->fetchAll();

        if (empty($pedidos)) {
            return [];
        }

        $ids = array_map(static fn(array $p): int => (int) $p['ID_PEDIDO'], $pedidos);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $sqlItems = "SELECT
                         d.ID_DETALLE,
                         d.ID_PEDIDO,
                         d.ID_PLATILLO,
                         d.CANTIDAD,
                         d.PRECIO_UNITARIO,
                         d.OBSERVACIONES,
                         d.ESTADO_COCINA,
                         pl.NOMBRE AS NOMBRE_PLATILLO,
                         pl.IMAGEN_URL
                     FROM detalle_pedidos d
                     INNER JOIN platillos pl ON pl.ID_PLATILLO = d.ID_PLATILLO
                     WHERE d.ID_PEDIDO IN ($placeholders)
                     ORDER BY d.ID_DETALLE ASC";

        $stmtItems = $this->db->prepare($sqlItems);
        $stmtItems->execute($ids);
        $todosItems = $stmtItems->fetchAll();

        $itemsPorPedido = [];
        foreach ($todosItems as $item) {
            $itemsPorPedido[(int) $item['ID_PEDIDO']][] = $item;
        }

        foreach ($pedidos as &$pedido) {
            $idPedido = (int) $pedido['ID_PEDIDO'];
            $items = $itemsPorPedido[$idPedido] ?? [];
            $totalItems = count($items);
            $itemsListos = 0;

            foreach ($items as $it) {
                $st = strtolower((string) ($it['ESTADO_COCINA'] ?? ''));
                if ($st === 'listo' || $st === 'servido') {
                    $itemsListos++;
                }
            }

            $pedido['items'] = $items;
            $pedido['total_items'] = $totalItems;
            $pedido['items_listos'] = $itemsListos;
        }
        unset($pedido);

        return $pedidos;
    }

    public function actualizarEstadoItem(int $idDetalle, string $estadoCocina): array
    {
        $this->db->beginTransaction();

        try {
            $sqlUpdate = "UPDATE detalle_pedidos
                          SET ESTADO_COCINA = :estado_cocina
                          WHERE ID_DETALLE = :id_detalle";
            $stmtUpdate = $this->db->prepare($sqlUpdate);
            $stmtUpdate->execute([
                ':estado_cocina' => $estadoCocina,
                ':id_detalle'    => $idDetalle,
            ]);

            if ($stmtUpdate->rowCount() === 0) {
                $stmtCheck = $this->db->prepare("SELECT ID_PEDIDO FROM detalle_pedidos WHERE ID_DETALLE = :id");
                $stmtCheck->execute([':id' => $idDetalle]);
                $existe = $stmtCheck->fetch();
                if (!$existe) {
                    throw new RuntimeException('Ítem de comanda no encontrado.');
                }
            }

            $stmtPedidoId = $this->db->prepare("SELECT ID_PEDIDO FROM detalle_pedidos WHERE ID_DETALLE = :id LIMIT 1");
            $stmtPedidoId->execute([':id' => $idDetalle]);
            $idPedido = (int) $stmtPedidoId->fetchColumn();

            $stmtConteo = $this->db->prepare("SELECT
                                                COUNT(*) AS total,
                                                SUM(CASE WHEN LOWER(ESTADO_COCINA) IN ('listo', 'servido') THEN 1 ELSE 0 END) AS listos
                                              FROM detalle_pedidos
                                              WHERE ID_PEDIDO = :id_pedido");
            $stmtConteo->execute([':id_pedido' => $idPedido]);
            $conteo = $stmtConteo->fetch();

            $total = (int) ($conteo['total'] ?? 0);
            $listos = (int) ($conteo['listos'] ?? 0);
            $nuevoEstadoPedido = ($total > 0 && $total === $listos) ? 'listo' : 'en_cocina';

            $stmtPedido = $this->db->prepare("UPDATE pedidos
                                              SET ESTADO = :estado
                                              WHERE ID_PEDIDO = :id_pedido
                                                AND ESTADO IN ('abierto', 'en_cocina', 'listo')");
            $stmtPedido->execute([
                ':estado'    => $nuevoEstadoPedido,
                ':id_pedido' => $idPedido,
            ]);

            $this->db->commit();

            return [
                'id_pedido'     => $idPedido,
                'estado_pedido' => $nuevoEstadoPedido,
                'total_items'   => $total,
                'items_listos'  => $listos,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function marcarOrdenLista(int $idPedido): void
    {
        $this->db->beginTransaction();

        try {
            $stmtItems = $this->db->prepare("UPDATE detalle_pedidos
                                             SET ESTADO_COCINA = 'listo'
                                             WHERE ID_PEDIDO = :id_pedido");
            $stmtItems->execute([':id_pedido' => $idPedido]);

            $stmtPedido = $this->db->prepare("UPDATE pedidos
                                              SET ESTADO = 'listo'
                                              WHERE ID_PEDIDO = :id_pedido");
            $stmtPedido->execute([':id_pedido' => $idPedido]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}