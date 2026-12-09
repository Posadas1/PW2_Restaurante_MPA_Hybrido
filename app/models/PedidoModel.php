<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class PedidoModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerPedidoActivoPorMesa(int $idMesa): ?array
    {
        $sql = "SELECT ID_PEDIDO, ESTADO
                FROM pedidos
                WHERE ID_MESA = :id_mesa
                  AND LOWER(COALESCE(ESTADO, '')) NOT IN ('facturado', 'pagado', 'cancelado')
                ORDER BY ID_PEDIDO DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_mesa' => $idMesa]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function mesaEstaOcupada(int $idMesa): bool
    {
        $sql = "SELECT ESTADO FROM mesas WHERE ID_MESA = :id_mesa LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_mesa' => $idMesa]);
        $estado = strtolower(trim((string) $stmt->fetchColumn()));

        return $estado === 'ocupada' || $this->obtenerPedidoActivoPorMesa($idMesa) !== null;
    }

    public function obtenerPedidos(): array
    {
        $sql = "SELECT
                    p.ID_PEDIDO,
                    p.ID_MESA,
                    p.ID_MESERO,
                    p.ESTADO,
                    p.NOTAS_GENERALES,
                    p.CREADO_EN,
                    p.ACTUALIZADO_EN,
                    m.NUMERO_MESA,
                    u.NOMBRE_COMPLETO AS NOMBRE_MESERO,
                    COALESCE(SUM(d.CANTIDAD * d.PRECIO_UNITARIO), 0) AS TOTAL_ESTIMADO,
                    COALESCE(SUM(d.CANTIDAD), 0) AS TOTAL_ITEMS
                FROM pedidos p
                INNER JOIN mesas m ON m.ID_MESA = p.ID_MESA
                INNER JOIN usuarios u ON u.ID_USUARIO = p.ID_MESERO
                LEFT JOIN detalle_pedidos d ON d.ID_PEDIDO = p.ID_PEDIDO
                WHERE LOWER(COALESCE(p.ESTADO, '')) NOT IN ('facturado', 'pagado', 'cancelado')
                GROUP BY p.ID_PEDIDO
                ORDER BY p.ID_PEDIDO DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function obtenerDetallePedido(int $idPedido): ?array
    {
        $sqlPedido = "SELECT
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
                      WHERE p.ID_PEDIDO = :id_pedido
                      LIMIT 1";

        $stmtPedido = $this->db->prepare($sqlPedido);
        $stmtPedido->execute([':id_pedido' => $idPedido]);
        $pedido = $stmtPedido->fetch();

        if (!$pedido) {
            return null;
        }

        $sqlDetalle = "SELECT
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
                       WHERE d.ID_PEDIDO = :id_pedido
                       ORDER BY d.ID_DETALLE ASC";

        $stmtDetalle = $this->db->prepare($sqlDetalle);
        $stmtDetalle->execute([':id_pedido' => $idPedido]);
        $pedido['items'] = $stmtDetalle->fetchAll();

        return $pedido;
    }

    public function crearPedido(array $datos): int
    {
        $this->db->beginTransaction();

        try {
            $sqlPedido = "INSERT INTO pedidos (
                            ID_MESA,
                            ID_MESERO,
                            ESTADO,
                            NOTAS_GENERALES
                          ) VALUES (
                            :id_mesa,
                            :id_mesero,
                            :estado,
                            :notas_generales
                          )";

            $stmtPedido = $this->db->prepare($sqlPedido);
            $stmtPedido->execute([
                ':id_mesa'         => (int) $datos['id_mesa'],
                ':id_mesero'       => (int) $datos['id_mesero'],
                ':estado'          => $datos['estado'] ?? 'en_cocina',
                ':notas_generales' => $datos['notas_generales'] ?? null,
            ]);

            $idPedido = (int) $this->db->lastInsertId();
            if ($idPedido <= 0) {
                throw new RuntimeException('No se obtuvo un ID_PEDIDO válido al insertar en pedidos.');
            }

            $estadoMesa = $datos['estado_mesa'] ?? null;
            if ($estadoMesa !== null && (int) $datos['id_mesa'] > 0) {
                $sqlMesa = "UPDATE mesas
                            SET ESTADO = :estado_mesa
                            WHERE ID_MESA = :id_mesa";
                $stmtMesa = $this->db->prepare($sqlMesa);
                $stmtMesa->execute([
                    ':estado_mesa' => $estadoMesa,
                    ':id_mesa'     => (int) $datos['id_mesa'],
                ]);
            }

            $sqlDetalle = "INSERT INTO detalle_pedidos (
                             ID_PEDIDO,
                             ID_PLATILLO,
                             CANTIDAD,
                             PRECIO_UNITARIO,
                             OBSERVACIONES,
                             ESTADO_COCINA
                           ) VALUES (
                             :id_pedido,
                             :id_platillo,
                             :cantidad,
                             :precio_unitario,
                             :observaciones,
                             :estado_cocina
                           )";

            $stmtDetalle = $this->db->prepare($sqlDetalle);

            foreach ($datos['items'] as $item) {
                $stmtDetalle->execute([
                    ':id_pedido'       => $idPedido,
                    ':id_platillo'     => (int) $item['platillo_id'],
                    ':cantidad'        => max(1, (int) $item['cantidad']),
                    ':precio_unitario' => (float) $item['precio_unitario'],
                    ':observaciones'   => !empty($item['nota']) ? trim((string) $item['nota']) : null,
                    ':estado_cocina'   => 'pendiente',
                ]);
            }

            $this->db->commit();
            return $idPedido;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function agregarItemsPedido(int $idPedido, array $items): void
    {
        $this->db->beginTransaction();

        try {
            $sqlDetalle = "INSERT INTO detalle_pedidos (
                             ID_PEDIDO,
                             ID_PLATILLO,
                             CANTIDAD,
                             PRECIO_UNITARIO,
                             OBSERVACIONES,
                             ESTADO_COCINA
                           ) VALUES (
                             :id_pedido,
                             :id_platillo,
                             :cantidad,
                             :precio_unitario,
                             :observaciones,
                             :estado_cocina
                           )";

            $stmtDetalle = $this->db->prepare($sqlDetalle);

            foreach ($items as $item) {
                $stmtDetalle->execute([
                    ':id_pedido'       => $idPedido,
                    ':id_platillo'     => (int) $item['platillo_id'],
                    ':cantidad'        => max(1, (int) $item['cantidad']),
                    ':precio_unitario' => (float) $item['precio_unitario'],
                    ':observaciones'   => !empty($item['nota']) ? trim((string) $item['nota']) : null,
                    ':estado_cocina'   => 'pendiente',
                ]);
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}