<?php

declare(strict_types=1);

class MenuController
{
    private const URL = '/restaurante-app/index.php?modulo=menu';

    public function __construct(private MenuModel $modelo)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['token'] ??= bin2hex(random_bytes(16));
    }

    public function manejar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->procesarPost();
            return;
        }

        $categorias = $this->modelo->listarCategorias(false);
        $platillos = $this->modelo->listarPlatillos();
        $mensaje = $_SESSION['mensaje'] ?? null;
        unset($_SESSION['mensaje']);

        require __DIR__ . '/../../views/menu/index.php';
    }

    private function procesarPost(): void
    {
        if (
            !empty($_SESSION['token']) &&
            !hash_equals((string) $_SESSION['token'], (string) ($_POST['token'] ?? ''))
        ) {
            http_response_code(403);
            exit('Solicitud no válida');
        }

        $accion = (string) ($_POST['accion'] ?? '');

        try {
            switch ($accion) {
                case 'crear_platillo':
                    $this->modelo->crearPlatillo(
                        (int) ($_POST['id_categoria'] ?? 0),
                        (string) ($_POST['nombre'] ?? ''),
                        ($_POST['descripcion'] ?? '') !== '' ? (string) $_POST['descripcion'] : null,
                        (float) ($_POST['precio'] ?? 0),
                        ($_POST['imagen_url'] ?? '') !== '' ? (string) $_POST['imagen_url'] : null,
                        !empty($_POST['disponible'])
                    );
                    $this->avisar(true, 'Platillo agregado correctamente.');
                    break;

                case 'editar_platillo':
                    $this->modelo->actualizarPlatillo(
                        (int) ($_POST['id'] ?? 0),
                        (int) ($_POST['id_categoria'] ?? 0),
                        (string) ($_POST['nombre'] ?? ''),
                        ($_POST['descripcion'] ?? '') !== '' ? (string) $_POST['descripcion'] : null,
                        (float) ($_POST['precio'] ?? 0),
                        ($_POST['imagen_url'] ?? '') !== '' ? (string) $_POST['imagen_url'] : null,
                        !empty($_POST['disponible'])
                    );
                    $this->avisar(true, 'Platillo actualizado correctamente.');
                    break;

                case 'eliminar_platillo':
                    $ok = $this->modelo->eliminarPlatillo((int) ($_POST['id'] ?? 0));
                    $this->avisar($ok, 'Platillo eliminado.', 'No se pudo eliminar el platillo.');
                    break;

                case 'crear_categoria':
                    $this->modelo->crearCategoria(
                        (string) ($_POST['nombre'] ?? ''),
                        ($_POST['descripcion'] ?? '') !== '' ? (string) $_POST['descripcion'] : null,
                        !empty($_POST['activa'])
                    );
                    $this->avisar(true, 'Categoría creada correctamente.');
                    break;

                case 'editar_categoria':
                    $this->modelo->actualizarCategoria(
                        (int) ($_POST['id'] ?? 0),
                        (string) ($_POST['nombre'] ?? ''),
                        ($_POST['descripcion'] ?? '') !== '' ? (string) $_POST['descripcion'] : null,
                        !empty($_POST['activa'])
                    );
                    $this->avisar(true, 'Categoría actualizada correctamente.');
                    break;

                case 'eliminar_categoria':
                    $ok = $this->modelo->eliminarCategoria((int) ($_POST['id'] ?? 0));
                    $this->avisar($ok, 'Categoría eliminada.', 'No se pudo eliminar la categoría.');
                    break;

                default:
                    $this->avisar(false, '', 'Acción no reconocida.');
                    break;
            }
        } catch (Throwable $e) {
            $this->avisar(false, '', $e->getMessage());
        }

        header('Location: ' . self::URL);
        exit;
    }

    private function avisar(bool $ok, string $exito, string $error = ''): void
    {
        $_SESSION['mensaje'] = [
            'ok' => $ok,
            'texto' => $ok ? $exito : ($error !== '' ? $error : 'Ocurrió un error.'),
        ];
    }
}