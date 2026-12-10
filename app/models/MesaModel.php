<?php

class MesaModel
{
    // Estados de pedido pendientes de liquidar (los mismos del trigger de la BD)
    private const ESTADOS_PENDIENTES = "'abierto','en_cocina','listo','servido'";

    public function __construct(private PDO $db)
    {
    }

    public function listar(): array
    {
        $sql = "SELECT m.ID_MESA AS id, m.NUMERO_MESA AS codigo,
                       m.CAPACIDAD AS capacidad, m.ESTADO AS estado,
                       m.ORIENTACION AS orientacion, m.POS_X AS pos_x, m.POS_Y AS pos_y,
                       COUNT(p.ID_PEDIDO) AS pendientes
                FROM mesas m
                LEFT JOIN pedidos p
                       ON p.ID_MESA = m.ID_MESA
                      AND p.ESTADO IN (" . self::ESTADOS_PENDIENTES . ")
                GROUP BY m.ID_MESA, m.NUMERO_MESA, m.CAPACIDAD, m.ESTADO,
                         m.ORIENTACION, m.POS_X, m.POS_Y
                ORDER BY m.NUMERO_MESA";
        return $this->db->query($sql)->fetchAll();
    }

    // Reservaciones vigentes (de hoy en adelante), agrupadas por mesa
    public function reservacionesPorMesa(): array
    {
        $sql = "SELECT ID_MESA, NOMBRE_CLIENTE AS cliente, CANTIDAD_PERSONAS AS personas,
                       FECHA_RESERVA AS fecha, ESTADO AS estado
                FROM reservaciones
                WHERE ESTADO IN ('pendiente','confirmada') AND FECHA_RESERVA >= CURDATE()
                ORDER BY FECHA_RESERVA";
        $porMesa = [];
        foreach ($this->db->query($sql)->fetchAll() as $r) {
            $porMesa[$r['ID_MESA']][] = $r;
        }
        return $porMesa;
    }

    // Solo lectura: detalle de las órdenes pendientes (el módulo Pedidos las crea)
    public function ordenesPorMesa(): array
    {
        $sql = "SELECT p.ID_MESA, p.ID_PEDIDO, p.ESTADO, d.CANTIDAD, d.PRECIO_UNITARIO, pl.NOMBRE
                FROM pedidos p
                LEFT JOIN detalle_pedidos d
                       ON d.ID_PEDIDO = p.ID_PEDIDO AND d.ESTADO_COCINA <> 'cancelado'
                LEFT JOIN platillos pl ON pl.ID_PLATILLO = d.ID_PLATILLO
                WHERE p.ESTADO IN (" . self::ESTADOS_PENDIENTES . ")
                ORDER BY p.ID_PEDIDO, d.ID_DETALLE";
        $porMesa = [];
        foreach ($this->db->query($sql)->fetchAll() as $f) {
            $porMesa[$f['ID_MESA']][$f['ID_PEDIDO']]['estado'] = $f['ESTADO'];
            $porMesa[$f['ID_MESA']][$f['ID_PEDIDO']]['items'] ??= [];
            if ($f['NOMBRE'] !== null) {
                $porMesa[$f['ID_MESA']][$f['ID_PEDIDO']]['items'][] = $f;
            }
        }
        return $porMesa;
    }

    public function buscar(int $id): ?array
    {
        $st = $this->db->prepare(
            'SELECT ID_MESA AS id, NUMERO_MESA AS codigo, CAPACIDAD AS capacidad,
                    ORIENTACION AS orientacion, POS_X AS pos_x, POS_Y AS pos_y
             FROM mesas WHERE ID_MESA = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function crear(string $codigo, int $capacidad): void
    {
        $st = $this->db->prepare('INSERT INTO mesas (NUMERO_MESA, CAPACIDAD) VALUES (?, ?)');
        $st->execute([$codigo, $capacidad]);
    }

    public function actualizar(int $id, string $codigo, int $capacidad): void
    {
        $st = $this->db->prepare('UPDATE mesas SET NUMERO_MESA = ?, CAPACIDAD = ? WHERE ID_MESA = ?');
        $st->execute([$codigo, $capacidad, $id]);
    }

    public function actualizarLayout(int $id, string $orientacion, int $posX, int $posY): bool
    {
        $orientacion = $orientacion === 'vertical' ? 'vertical' : 'horizontal';
        $posX = max(0, $posX);
        $posY = max(0, $posY);

        $st = $this->db->prepare(
            'UPDATE mesas SET ORIENTACION = ?, POS_X = ?, POS_Y = ? WHERE ID_MESA = ?'
        );
        $st->execute([$orientacion, $posX, $posY, $id]);
        return $st->rowCount() >= 0;
    }

    public function ocupar(int $id): bool
    {
        $st = $this->db->prepare(
            "UPDATE mesas SET ESTADO = 'ocupada' WHERE ID_MESA = ? AND ESTADO <> 'ocupada'"
        );
        $st->execute([$id]);
        return $st->rowCount() === 1;
    }

    public function contarPendientes(int $id): int
    {
        $st = $this->db->prepare(
            'SELECT COUNT(*) FROM pedidos
             WHERE ID_MESA = ? AND ESTADO IN (' . self::ESTADOS_PENDIENTES . ')'
        );
        $st->execute([$id]);
        return (int) $st->fetchColumn();
    }

    // Regla de negocio: no se libera una mesa con pedidos sin liquidar
    public function liberar(int $id): bool
    {
        $propia = !$this->db->inTransaction();
        if ($propia) {
            $this->db->beginTransaction();
        }

        try {
            $st = $this->db->prepare('SELECT ID_MESA FROM mesas WHERE ID_MESA = ? FOR UPDATE');
            $st->execute([$id]);
            $puede = $st->fetch() && $this->contarPendientes($id) === 0;

            if ($puede) {
                $up = $this->db->prepare("UPDATE mesas SET ESTADO = 'disponible' WHERE ID_MESA = ?");
                $up->execute([$id]);
            }
            if ($propia) {
                $this->db->commit();
            }
            return (bool) $puede;
        } catch (Throwable $e) {
            if ($propia) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function eliminar(int $id): bool
    {
        // Solo mesas disponibles y sin pedidos ni reservaciones
        $st = $this->db->prepare(
            "DELETE FROM mesas WHERE ID_MESA = ? AND ESTADO = 'disponible'
             AND NOT EXISTS (SELECT 1 FROM pedidos WHERE ID_MESA = ?)
             AND NOT EXISTS (SELECT 1 FROM reservaciones WHERE ID_MESA = ?)"
        );
        $st->execute([$id, $id, $id]);
        return $st->rowCount() === 1;
    }
}