<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

class Usuario
{
    private PDO $db;
    public function __construct() { $this->db = Database::getConnection(); }

    public function buscarPorUsuario(string $usuario): ?array
    {
        $sql = "SELECT u.ID_USUARIO, u.ID_ROL, u.NOMBRE_COMPLETO, u.USUARIO,
                       u.PASSWORD_HASH, u.ACTIVO, r.NOMBRE AS NOMBRE_ROL
                FROM usuarios u
                INNER JOIN roles r ON r.ID_ROL = u.ID_ROL
                WHERE u.USUARIO = :usuario AND r.ACTIVO = 1
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['usuario' => $usuario]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }
}
