<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/UsuarioModel.php';

class AuthController
{
    private Usuario $modelo;

    public function __construct()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $this->modelo = new Usuario();
    }

    public function login(string $nombreUsuario, string $contrasena): array
    {
        $nombreUsuario = trim($nombreUsuario);
        if ($nombreUsuario === '' || $contrasena === '') {
            return ['ok' => false, 'mensaje' => 'Ingrese su usuario y contraseña.'];
        }

        $usuario = $this->modelo->buscarPorUsuario($nombreUsuario);
        if (!$usuario || !password_verify($contrasena, (string)$usuario['PASSWORD_HASH'])) {
            return ['ok' => false, 'mensaje' => 'Usuario o contraseña incorrectos.'];
        }
        if ((int)$usuario['ACTIVO'] !== 1) {
            return ['ok' => false, 'mensaje' => 'La cuenta está desactivada.'];
        }

        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id' => (int)$usuario['ID_USUARIO'],
            'id_rol' => (int)$usuario['ID_ROL'],
            'rol' => (string)$usuario['NOMBRE_ROL'],
            'nombre' => (string)$usuario['NOMBRE_COMPLETO'],
            'usuario' => (string)$usuario['USUARIO'],
        ];
        $_SESSION['usuario_nombre'] = (string)$usuario['NOMBRE_COMPLETO'];
        $_SESSION['usuario_rol'] = (string)$usuario['NOMBRE_ROL'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        return ['ok' => true, 'mensaje' => 'Acceso correcto.'];
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $p['path'],
                $p['domain'],
                (bool)$p['secure'],
                (bool)$p['httponly']
            );
        }
        session_destroy();
    }
}