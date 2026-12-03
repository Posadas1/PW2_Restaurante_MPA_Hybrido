<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/Cocina.php';

class CocinaController
{
    private Cocina $modelo;
    public function __construct() { $this->modelo = new Cocina(); }

    public function obtenerPedidos(): array { return $this->modelo->obtenerPedidos(); }

    public function actualizar(int $idDetalle, string $estado): bool
    {
        return $this->modelo->actualizarEstado($idDetalle, $estado);
    }
}
