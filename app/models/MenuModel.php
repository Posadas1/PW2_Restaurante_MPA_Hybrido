<?php

declare(strict_types=1);

class MenuModel
{
    private PDO $conexion;

    // El controlador le pasará la conexión PDO compartida del proyecto.
    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    public function listarCategorias(bool $soloActivas = false): array
    {
        $sql = '
            SELECT
                ID_CATEGORIA AS id,
                NOMBRE AS nombre,
                DESCRIPCION AS descripcion,
                ACTIVA AS activa
            FROM categorias
        ';

        if ($soloActivas) {
            $sql .= ' WHERE ACTIVA = 1';
        }

        $sql .= ' ORDER BY NOMBRE';

        return $this->conexion
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerCategoria(int $id): ?array
    {
        $sql = '
            SELECT
                ID_CATEGORIA AS id,
                NOMBRE AS nombre,
                DESCRIPCION AS descripcion,
                ACTIVA AS activa
            FROM categorias
            WHERE ID_CATEGORIA = :id
        ';

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([':id' => $id]);

        $categoria = $consulta->fetch(PDO::FETCH_ASSOC);

        return $categoria ?: null;
    }

    public function crearCategoria(
        string $nombre,
        ?string $descripcion = null,
        bool $activa = true
    ): int {
        $sql = '
            INSERT INTO categorias (NOMBRE, DESCRIPCION, ACTIVA)
            VALUES (:nombre, :descripcion, :activa)
        ';

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([
            ':nombre' => trim($nombre),
            ':descripcion' => $descripcion,
            ':activa' => $activa ? 1 : 0,
        ]);

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizarCategoria(
        int $id,
        string $nombre,
        ?string $descripcion,
        bool $activa
    ): bool {
        $sql = '
            UPDATE categorias
            SET NOMBRE = :nombre,
                DESCRIPCION = :descripcion,
                ACTIVA = :activa
            WHERE ID_CATEGORIA = :id
        ';

        $consulta = $this->conexion->prepare($sql);

        return $consulta->execute([
            ':id' => $id,
            ':nombre' => trim($nombre),
            ':descripcion' => $descripcion,
            ':activa' => $activa ? 1 : 0,
        ]);
    }

    public function eliminarCategoria(int $id): bool
    {
        $consulta = $this->conexion->prepare(
            'SELECT COUNT(*) FROM platillos WHERE ID_CATEGORIA = :id'
        );
        $consulta->execute([':id' => $id]);

        if ((int) $consulta->fetchColumn() > 0) {
            throw new RuntimeException(
                'No se puede eliminar la categoría porque todavía tiene platillos.'
            );
        }

        $consulta = $this->conexion->prepare(
            'DELETE FROM categorias WHERE ID_CATEGORIA = :id'
        );
        $consulta->execute([':id' => $id]);

        return $consulta->rowCount() > 0;
    }

    public function listarPlatillos(
        ?int $idCategoria = null,
        ?string $busqueda = null
    ): array {
        $sql = '
            SELECT
                p.ID_PLATILLO AS id,
                p.ID_CATEGORIA AS id_categoria,
                c.NOMBRE AS categoria,
                p.NOMBRE AS nombre,
                p.DESCRIPCION AS descripcion,
                p.PRECIO AS precio,
                p.IMAGEN_URL AS imagen_url,
                p.DISPONIBLE AS disponible
            FROM platillos p
            INNER JOIN categorias c
                ON c.ID_CATEGORIA = p.ID_CATEGORIA
            WHERE 1 = 1
        ';

        $parametros = [];

        if ($idCategoria !== null) {
            $sql .= ' AND p.ID_CATEGORIA = :id_categoria';
            $parametros[':id_categoria'] = $idCategoria;
        }

        if ($busqueda !== null && trim($busqueda) !== '') {
            $sql .= '
                AND (
                    p.NOMBRE LIKE :nombre
                    OR p.DESCRIPCION LIKE :descripcion
                    OR c.NOMBRE LIKE :categoria
                )
            ';

            $termino = '%' . trim($busqueda) . '%';
            $parametros[':nombre'] = $termino;
            $parametros[':descripcion'] = $termino;
            $parametros[':categoria'] = $termino;
        }

        $sql .= ' ORDER BY c.NOMBRE, p.NOMBRE';

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute($parametros);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPlatillo(int $id): ?array
    {
        $sql = '
            SELECT
                p.ID_PLATILLO AS id,
                p.ID_CATEGORIA AS id_categoria,
                c.NOMBRE AS categoria,
                p.NOMBRE AS nombre,
                p.DESCRIPCION AS descripcion,
                p.PRECIO AS precio,
                p.IMAGEN_URL AS imagen_url,
                p.DISPONIBLE AS disponible
            FROM platillos p
            INNER JOIN categorias c
                ON c.ID_CATEGORIA = p.ID_CATEGORIA
            WHERE p.ID_PLATILLO = :id
        ';

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([':id' => $id]);

        $platillo = $consulta->fetch(PDO::FETCH_ASSOC);

        return $platillo ?: null;
    }

    public function crearPlatillo(
        int $idCategoria,
        string $nombre,
        ?string $descripcion,
        float $precio,
        ?string $imagenUrl = null,
        bool $disponible = true
    ): int {
        $sql = '
            INSERT INTO platillos (
                ID_CATEGORIA,
                NOMBRE,
                DESCRIPCION,
                PRECIO,
                IMAGEN_URL,
                DISPONIBLE
            )
            VALUES (
                :id_categoria,
                :nombre,
                :descripcion,
                :precio,
                :imagen_url,
                :disponible
            )
        ';

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute([
            ':id_categoria' => $idCategoria,
            ':nombre' => trim($nombre),
            ':descripcion' => $descripcion,
            ':precio' => $precio,
            ':imagen_url' => $imagenUrl,
            ':disponible' => $disponible ? 1 : 0,
        ]);

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizarPlatillo(
        int $id,
        int $idCategoria,
        string $nombre,
        ?string $descripcion,
        float $precio,
        ?string $imagenUrl,
        bool $disponible
    ): bool {
        $sql = '
            UPDATE platillos
            SET ID_CATEGORIA = :id_categoria,
                NOMBRE = :nombre,
                DESCRIPCION = :descripcion,
                PRECIO = :precio,
                IMAGEN_URL = :imagen_url,
                DISPONIBLE = :disponible
            WHERE ID_PLATILLO = :id
        ';

        $consulta = $this->conexion->prepare($sql);

        return $consulta->execute([
            ':id' => $id,
            ':id_categoria' => $idCategoria,
            ':nombre' => trim($nombre),
            ':descripcion' => $descripcion,
            ':precio' => $precio,
            ':imagen_url' => $imagenUrl,
            ':disponible' => $disponible ? 1 : 0,
        ]);
    }

    public function cambiarDisponibilidad(
        int $id,
        bool $disponible
    ): bool {
        $sql = '
            UPDATE platillos
            SET DISPONIBLE = :disponible
            WHERE ID_PLATILLO = :id
        ';

        $consulta = $this->conexion->prepare($sql);

        return $consulta->execute([
            ':id' => $id,
            ':disponible' => $disponible ? 1 : 0,
        ]);
    }

    public function eliminarPlatillo(int $id): bool
    {
        $consulta = $this->conexion->prepare(
            'SELECT COUNT(*) FROM detalle_pedidos WHERE ID_PLATILLO = :id'
        );
        $consulta->execute([':id' => $id]);

        if ((int) $consulta->fetchColumn() > 0) {
            throw new RuntimeException(
                'No se puede eliminar el platillo porque aparece en pedidos.'
            );
        }

        $consulta = $this->conexion->prepare(
            'DELETE FROM platillos WHERE ID_PLATILLO = :id'
        );
        $consulta->execute([':id' => $id]);

        return $consulta->rowCount() > 0;
    }
}