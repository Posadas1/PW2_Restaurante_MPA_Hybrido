<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../models/MesaModel.php';

class MesaController
{
    private const URL = '/restaurante-app/index.php?modulo=mesas';
    private MesaModel $modelo;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['token'] ??= bin2hex(random_bytes(16));
        $this->modelo = new MesaModel(Database::getConnection());
    }

    public function manejar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->procesar();
        }

        $mesas = $this->modelo->listar();
        $reservas = $this->modelo->reservacionesPorMesa();
        $ordenes = $this->modelo->ordenesPorMesa();
        $editar = isset($_GET['editar']) ? $this->modelo->buscar((int) $_GET['editar']) : null;
        $mensaje = $_SESSION['mensaje'] ?? null;
        unset($_SESSION['mensaje']);

        require __DIR__ . '/../../views/mesas/index.php';
    }

    private function procesar(): void
    {
        if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
            http_response_code(403);
            exit('Solicitud no válida');
        }

        $accion = $_POST['accion'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);

        try {
            switch ($accion) {
                case 'guardar':
                    $this->guardar($id);
                    break;
                case 'ocupar':
                    $this->avisar($this->modelo->ocupar($id), 'Mesa ocupada.', 'La mesa ya estaba ocupada.');
                    break;
                case 'liberar':
                    $this->avisar($this->modelo->liberar($id), 'Mesa liberada.', 'No se puede liberar: tiene pedidos pendientes de liquidar.');
                    break;
                case 'eliminar':
                    $this->avisar($this->modelo->eliminar($id), 'Mesa eliminada.', 'No se puede eliminar: no está disponible o tiene pedidos o reservaciones.');
                    break;
                case 'actualizar_layout':
                    $orientacion = (($_POST['orientacion'] ?? 'horizontal') === 'vertical') ? 'vertical' : 'horizontal';
                    $posX = max(0, (int) ($_POST['pos_x'] ?? 0));
                    $posY = max(0, (int) ($_POST['pos_y'] ?? 0));

                    $ok = $id > 0 && $this->modelo->actualizarLayout($id, $orientacion, $posX, $posY);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['ok' => $ok]);
                    exit;
            }
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $this->avisar(false, '', 'Ya existe una mesa con ese número.');
        }

        header('Location: ' . self::URL);
        exit;
    }

    private function guardar(int $id): void
    {
        $codigo = strtoupper(trim($_POST['codigo'] ?? ''));
        $capacidad = (int) ($_POST['capacidad'] ?? 0);
        $orientacion = (($_POST['orientacion'] ?? 'horizontal') === 'vertical') ? 'vertical' : 'horizontal';

        if ($codigo === '' || strlen($codigo) > 10 || $capacidad < 1 || $capacidad > 30) {
            $this->avisar(false, '', 'Revisa el número y la capacidad (1 a 30).');
            return;
        }

        if ($id > 0) {
            $this->modelo->actualizar($id, $codigo, $capacidad, $orientacion);
            $this->avisar(true, 'Mesa actualizada.', '');
        } else {
            $this->modelo->crear($codigo, $capacidad, $orientacion);
            $this->avisar(true, 'Mesa creada.', '');
        }
    }

    private function avisar(bool $ok, string $exito, string $error): void
    {
        $_SESSION['mensaje'] = ['ok' => $ok, 'texto' => $ok ? $exito : $error];
    }
}