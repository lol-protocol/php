<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Api\Peticion;
use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Auth\Credenciales;
use SistemaNuevo\Auth\Csrf;
use SistemaNuevo\Auth\Sesion;
use SistemaNuevo\Datos\AlmacenIntentosLogin;
use SistemaNuevo\Datos\ConexionBd;

/** Endpoints de sesión: /api/login, /api/logout, /api/session. */
final class SesionEndpoint
{
    public static function login(): void
    {
        $pdo = ConexionBd::obtener();
        $intentos = new AlmacenIntentosLogin($pdo);
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';

        $bloqueadaHasta = $intentos->bloqueadaHasta($ip);
        if ($bloqueadaHasta !== null) {
            Respuestas::error(429, 'demasiados_intentos', 'demasiados intentos fallidos, probá de nuevo más tarde', ['retry_after' => $bloqueadaHasta]);
            return;
        }

        $body = Peticion::cuerpoJson();
        $username = is_string($body['username'] ?? null) ? $body['username'] : '';
        $password = is_string($body['password'] ?? null) ? $body['password'] : '';

        if ($username === '' || $password === '' || !Credenciales::verificar($pdo, $username, $password)) {
            $bloqueadaAhora = $intentos->registrarFallo($ip);
            if ($bloqueadaAhora !== null) {
                Respuestas::error(429, 'demasiados_intentos', 'demasiados intentos fallidos, probá de nuevo más tarde', ['retry_after' => $bloqueadaAhora]);
                return;
            }
            Respuestas::error(401, 'credenciales_invalidas', 'usuario o contraseña incorrectos');
            return;
        }

        $intentos->limpiar($ip);
        Sesion::marcarAutenticado($username);
        Respuestas::responder([
            'authenticated' => true,
            'username' => $username,
            'csrf_token' => Csrf::obtenerToken(),
        ]);
    }

    public static function logout(): void
    {
        if (!Peticion::exigirCsrf()) {
            return;
        }

        Sesion::cerrar();
        Respuestas::responder(['authenticated' => false]);
    }

    public static function estado(): void
    {
        Respuestas::responder([
            'authenticated' => Sesion::estaAutenticado(),
            'username' => Sesion::usuarioActual(),
            'csrf_token' => Sesion::estaAutenticado() ? Csrf::obtenerToken() : null,
        ]);
    }
}
