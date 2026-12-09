<?php

declare(strict_types=1);

class MenuModel
{
    public function __construct(private PDO $conexion)
    {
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

        $sql .= ' ORDER BY NOMBRE ASC';

        return $this->conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function crearCategoria(string $nombre, ?string $descripcion = null, bool $activa = true): int
    {
        $nombreLimpio = trim($nombre);
        if ($nombreLimpio === '') {
            throw new InvalidArgumentException('El nombre de la categoría es obligatorio.');
        }

        $sql = '
            INSERT INTO categorias (NOMBRE, DESCRIPCION, ACTIVA)
            VALUES (:nombre, :descripcion, :activa)
        ';

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([
            ':nombre' => $nombreLimpio,
            ':descripcion' => $descripcion !== null && trim($descripcion) !== '' ? trim($descripcion) : null,
            ':activa' => $activa ? 1 : 0,
        ]);

        return (int) $this->conexion->lastInsertId();
    }

    public function actualizarCategoria(int $id, string $nombre, ?string $descripcion, bool $activa): bool
    {
        $nombreLimpio = trim($nombre);
        if ($id <= 0 || $nombreLimpio === '') {
            throw new InvalidArgumentException('Datos de categoría inválidos.');
        }

        $sql = '
            UPDATE categorias
            SET NOMBRE = :nombre,
                DESCRIPCION = :descripcion,
                ACTIVA = :activa
            WHERE ID_CATEGORIA = :id
        ';

        $stmt = $this->conexion->prepare($sql);

        return $stmt->execute([
            ':id' => $id,
            ':nombre' => $nombreLimpio,
            ':descripcion' => $descripcion !== null && trim($descripcion) !== '' ? trim($descripcion) : null,
            ':activa' => $activa ? 1 : 0,
        ]);
    }

    public function eliminarCategoria(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $check = $this->conexion->prepare('SELECT COUNT(*) FROM platillos WHERE ID_CATEGORIA = :id');
        $check->execute([':id' => $id]);

        if ((int) $check->fetchColumn() > 0) {
            throw new RuntimeException('No se puede eliminar la categoría porque tiene platillos asociados.');
        }

        $stmt = $this->conexion->prepare('DELETE FROM categorias WHERE ID_CATEGORIA = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function listarPlatillos(?int $idCategoria = null, ?string $busqueda = null): array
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
            INNER JOIN categorias c ON c.ID_CATEGORIA = p.ID_CATEGORIA
            WHERE 1 = 1
        ';

        $params = [];

        if ($idCategoria !== null && $idCategoria > 0) {
            $sql .= ' AND p.ID_CATEGORIA = :id_categoria';
            $params[':id_categoria'] = $idCategoria;
        }

        if ($busqueda !== null && trim($busqueda) !== '') {
            $termino = '%' . trim($busqueda) . '%';
            $sql .= ' AND (p.NOMBRE LIKE :nombre OR p.DESCRIPCION LIKE :descripcion OR c.NOMBRE LIKE :categoria)';
            $params[':nombre'] = $termino;
            $params[':descripcion'] = $termino;
            $params[':categoria'] = $termino;
        }

        $sql .= ' ORDER BY c.NOMBRE ASC, p.NOMBRE ASC';

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function crearPlatillo(
        int $idCategoria,
        string $nombre,
        ?string $descripcion,
        float $precio,
        ?string $imagenUrl = null,
        bool $disponible = true
    ): int {
        $nombreLimpio = trim($nombre);
        if ($idCategoria <= 0 || $nombreLimpio === '' || $precio < 0) {
            throw new InvalidArgumentException('Verifica categoría, nombre y precio del platillo.');
        }

        $sql = '
            INSERT INTO platillos (
                ID_CATEGORIA,
                NOMBRE,
                DESCRIPCION,
                PRECIO,
                IMAGEN_URL,
                DISPONIBLE
            ) VALUES (
                :id_categoria,
                :nombre,
                :descripcion,
                :precio,
                :imagen_url,
                :disponible
            )
        ';

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([
            ':id_categoria' => $idCategoria,
            ':nombre' => $nombreLimpio,
            ':descripcion' => $descripcion !== null && trim($descripcion) !== '' ? trim($descripcion) : null,
            ':precio' => $precio,
            ':imagen_url' => $imagenUrl !== null && trim($imagenUrl) !== '' ? trim($imagenUrl) : null,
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
        $nombreLimpio = trim($nombre);
        if ($id <= 0 || $idCategoria <= 0 || $nombreLimpio === '' || $precio < 0) {
            throw new InvalidArgumentException('Datos de platillo inválidos para actualizar.');
        }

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

        $stmt = $this->conexion->prepare($sql);

        return $stmt->execute([
            ':id' => $id,
            ':id_categoria' => $idCategoria,
            ':nombre' => $nombreLimpio,
            ':descripcion' => $descripcion !== null && trim($descripcion) !== '' ? trim($descripcion) : null,
            ':precio' => $precio,
            ':imagen_url' => $imagenUrl !== null && trim($imagenUrl) !== '' ? trim($imagenUrl) : null,
            ':disponible' => $disponible ? 1 : 0,
        ]);
    }

    public function eliminarPlatillo(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $check = $this->conexion->prepare('SELECT COUNT(*) FROM detalle_pedidos WHERE ID_PLATILLO = :id');
        $check->execute([':id' => $id]);

        if ((int) $check->fetchColumn() > 0) {
            throw new RuntimeException('No se puede eliminar el platillo porque ya forma parte de pedidos.');
        }

        $stmt = $this->conexion->prepare('DELETE FROM platillos WHERE ID_PLATILLO = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }
}