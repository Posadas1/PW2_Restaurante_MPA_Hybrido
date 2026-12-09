<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

class Usuario
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function buscarPorUsuario(string $nombreUsuario): ?array
    {
        $sql = 'SELECT
                    u.ID_USUARIO AS ID_USUARIO,
                    u.ID_ROL AS ID_ROL,
                    r.NOMBRE AS NOMBRE_ROL,
                    u.NOMBRE_COMPLETO AS NOMBRE_COMPLETO,
                    u.USUARIO AS USUARIO,
                    u.PASSWORD_HASH AS PASSWORD_HASH,
                    u.ACTIVO AS ACTIVO
                FROM usuarios u
                INNER JOIN roles r ON r.ID_ROL = u.ID_ROL
                WHERE u.USUARIO = :usuario
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usuario' => $nombreUsuario]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }
}