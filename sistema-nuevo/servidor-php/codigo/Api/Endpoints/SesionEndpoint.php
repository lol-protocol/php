<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Api\Consulta;
use SistemaNuevo\Api\Peticion;
use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Auth\Credenciales;
use SistemaNuevo\Auth\Csrf;
use SistemaNuevo\Auth\Proxy;
use SistemaNuevo\Auth\Sesion;
use SistemaNuevo\Datos\AlmacenIntentosLogin;
use SistemaNuevo\Datos\ConexionBd;

/** Endpoints de sesión: /api/login, /api/logout, /api/session. */
final class SesionEndpoint
{
    public static function login(): void
    {
        // Antes de contar nada: con GET, una imagen en otra página (<img src=".../api/login">) sumaba intentos fallidos y bloqueaba la IP.
        if (!Peticion::exigirMetodo('POST')) {
            return;
        }

        $pdo = ConexionBd::obtener();
        $intentos = new AlmacenIntentosLogin($pdo);
        $ip = Proxy::ipCliente();

        $bloqueadaHasta = $intentos->bloqueadaHasta($ip);
        if ($bloqueadaHasta !== null) {
            self::responderBloqueo($bloqueadaHasta);
            return;
        }

        $body = Peticion::cuerpoJson();
        $username = Consulta::texto($body, 'username');
        $password = Consulta::texto($body, 'password');

        if ($username === '' || $password === '' || !Credenciales::verificar($pdo, $username, $password)) {
            $bloqueadaAhora = $intentos->registrarFallo($ip);
            if ($bloqueadaAhora !== null) {
                self::responderBloqueo($bloqueadaAhora);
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

    private static function responderBloqueo(string $hasta): void
    {
        Respuestas::error(429, 'demasiados_intentos', 'demasiados intentos fallidos, probá de nuevo más tarde', ['retry_after' => $hasta]);
    }

    public static function logout(): void
    {
        if (!Peticion::exigirMutacion('POST')) {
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
