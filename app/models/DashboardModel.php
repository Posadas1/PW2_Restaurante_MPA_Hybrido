<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class DashboardModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function obtenerDatosPanel(): array
    {
        return [
            'ingresos_totales'   => $this->obtenerIngresosHoy(),
            'en_preparacion'    => $this->obtenerPedidosEnPreparacion(),
            'listos_para_servir' => $this->contarPedidosPorEstado(['listo']),
            'completados'        => $this->contarPedidosPorEstado(['facturado']),
            'por_cobrar'         => $this->obtenerPedidosPorCobrar(),
            'mesas_disponibles'  => $this->obtenerMesasDisponibles(),
            'platillos_agotados' => $this->obtenerPlatillosAgotados(),
        ];
    }

    private function obtenerIngresosHoy(): float
    {
        try {
            $sql = "SELECT COALESCE(SUM(TOTAL), 0) AS total
                    FROM facturas
                    WHERE DATE(EMITIDA_EN) = CURDATE() AND ESTADO = 'pagada'";
            $stmt = $this->db->query($sql);
            return (float) ($stmt->fetchColumn() ?? 0);
        } catch (Throwable $e) {
            return 0.0;
        }
    }

    private function contarPedidosPorEstado(array $estados): int
    {
        try {
            $placeholders = implode(',', array_fill(0, count($estados), '?'));
            $sql = "SELECT COUNT(*) FROM pedidos WHERE LOWER(ESTADO) IN ($placeholders)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(array_map('strtolower', $estados));
            return (int) ($stmt->fetchColumn() ?? 0);
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function obtenerPedidosEnPreparacion(): array
    {
        try {
            $sql = "SELECT
                        p.ID_PEDIDO,
                        p.ESTADO,
                        NULL AS TIPO_SERVICIO,
                        NULL AS CLIENTE_NOMBRE,
                        p.NOTAS_GENERALES,
                        p.CREADO_EN,
                        m.NUMERO_MESA,
                        COUNT(d.ID_DETALLE) AS total_items,
                        COALESCE(SUM(d.CANTIDAD * d.PRECIO_UNITARIO), 0) AS total_monto
                    FROM pedidos p
                    LEFT JOIN mesas m ON m.ID_MESA = p.ID_MESA
                    LEFT JOIN detalle_pedidos d ON d.ID_PEDIDO = p.ID_PEDIDO
                    WHERE LOWER(p.ESTADO) IN ('abierto', 'en_cocina')
                    GROUP BY p.ID_PEDIDO
                    ORDER BY p.ID_PEDIDO DESC
                    LIMIT 6";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }

    private function obtenerPedidosPorCobrar(): array
    {
        try {
            $sql = "SELECT
                        p.ID_PEDIDO,
                        p.ESTADO,
                        NULL AS TIPO_SERVICIO,
                        NULL AS CLIENTE_NOMBRE,
                        p.NOTAS_GENERALES,
                        p.CREADO_EN,
                        m.NUMERO_MESA,
                        COUNT(d.ID_DETALLE) AS total_items,
                        COALESCE(SUM(d.CANTIDAD * d.PRECIO_UNITARIO), 0) AS total_monto
                    FROM pedidos p
                    LEFT JOIN mesas m ON m.ID_MESA = p.ID_MESA
                    LEFT JOIN detalle_pedidos d ON d.ID_PEDIDO = p.ID_PEDIDO
                    WHERE LOWER(p.ESTADO) IN ('listo', 'servido')
                    GROUP BY p.ID_PEDIDO
                    ORDER BY p.ID_PEDIDO DESC
                    LIMIT 6";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }

    private function obtenerMesasDisponibles(): array
    {
        try {
            $sql = "SELECT NUMERO_MESA AS codigo, CAPACIDAD AS capacidad
                    FROM mesas
                    WHERE LOWER(COALESCE(ESTADO, 'disponible')) IN ('disponible', 'libre', 'activa')
                    ORDER BY ID_MESA ASC";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }

    private function obtenerPlatillosAgotados(): array
    {
        try {
            $sql = "SELECT ID_PLATILLO, ID_CATEGORIA, NOMBRE, DESCRIPCION, PRECIO, IMAGEN_URL, DISPONIBLE
                    FROM platillos
                    WHERE DISPONIBLE = 0
                    ORDER BY NOMBRE ASC";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }
}