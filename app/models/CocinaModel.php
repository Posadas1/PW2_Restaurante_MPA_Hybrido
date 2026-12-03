<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

class Cocina
{
    private PDO $db;
    public function __construct() { $this->db = Database::getConnection(); }

    public function obtenerPedidos(): array
    {
        $sql = "SELECT p.ID_PEDIDO, p.ESTADO AS ESTADO_PEDIDO, p.CREADO_EN,
                       m.NUMERO_MESA, u.NOMBRE_COMPLETO AS MESERO,
                       d.ID_DETALLE, d.CANTIDAD, d.PRECIO_UNITARIO,
                       d.OBSERVACIONES, d.ESTADO_COCINA,
                       pl.NOMBRE AS PLATILLO
                FROM pedidos p
                INNER JOIN mesas m ON m.ID_MESA = p.ID_MESA
                INNER JOIN usuarios u ON u.ID_USUARIO = p.ID_MESERO
                INNER JOIN detalle_pedidos d ON d.ID_PEDIDO = p.ID_PEDIDO
                INNER JOIN platillos pl ON pl.ID_PLATILLO = d.ID_PLATILLO
                WHERE p.ESTADO IN ('abierto', 'en_cocina')
                  AND d.ESTADO_COCINA IN ('pendiente', 'en_preparacion', 'listo')
                ORDER BY p.CREADO_EN ASC, p.ID_PEDIDO ASC, d.ID_DETALLE ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function actualizarEstado(int $idDetalle, string $estado): bool
    {
        $permitidos = ['en_preparacion', 'listo'];
        if (!in_array($estado, $permitidos, true)) return false;

        $sql = "UPDATE detalle_pedidos
                SET ESTADO_COCINA = :estado
                WHERE ID_DETALLE = :id
                  AND ESTADO_COCINA IN ('pendiente', 'en_preparacion')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['estado' => $estado, 'id' => $idDetalle]);
        return $stmt->rowCount() > 0;
    }
}
