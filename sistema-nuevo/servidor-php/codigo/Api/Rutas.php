<?php

declare(strict_types=1);

namespace SistemaNuevo\Api;

use SistemaNuevo\Api\Endpoints\AlertasConfigEndpoint;
use SistemaNuevo\Api\Endpoints\AlertasEndpoint;
use SistemaNuevo\Api\Endpoints\FiltrosEndpoint;
use SistemaNuevo\Api\Endpoints\KpisEndpoint;
use SistemaNuevo\Api\Endpoints\LineaTiempoEndpoint;
use SistemaNuevo\Api\Endpoints\NotasEndpoint;
use SistemaNuevo\Api\Endpoints\SesionEndpoint;
use SistemaNuevo\Api\Endpoints\UsuariosEndpoint;

/**
 * Tabla de rutas de la API: la única lista de qué método atiende cada ruta y cuáles exigen sesión.
 *
 * Cada entrada es [manejador] más sus marcas ('sesion', 'lectura'), con el manejador escrito "Clase::método" (un callable de
 * texto, que además sirve de identificador para los interruptores). Una ruta exige sesión iniciada salvo que lleve
 * 'sesion': esas (login, logout y session) manejan la sesión por su cuenta, así que no pasan por la barrera de
 * autenticación y la dejan abierta para escribirla. Por eso agregar un endpoint y no tocar nada más lo deja
 * protegido; lo que se olvida es, a lo sumo, una ruta de más con sesión, nunca una abierta a cualquiera.
 *
 * 'lectura' es una ruta que solo se lee: publico/index.php responde 405 a todo lo que no sea GET o HEAD. Las demás
 * verifican su método en el endpoint (Peticion::exigirMutacion o despachar).
 *
 * "{id}" captura un entero y se lo pasa al método como argumento.
 */
final class Rutas
{
    public const RUTAS = [
        '/api/login' => [SesionEndpoint::class . '::login', 'sesion'],
        '/api/logout' => [SesionEndpoint::class . '::logout', 'sesion'],
        '/api/session' => [SesionEndpoint::class . '::estado', 'sesion', 'lectura'],
        '/api/users' => [UsuariosEndpoint::class . '::usuarios', 'lectura'],
        '/api/groups' => [UsuariosEndpoint::class . '::grupos', 'lectura'],
        '/api/action-types' => [UsuariosEndpoint::class . '::tiposDeAccion', 'lectura'],
        '/api/alerts' => [AlertasEndpoint::class . '::mostrar', 'lectura'],
        '/api/alerts-config' => [AlertasConfigEndpoint::class . '::atender'],
        '/api/filtros' => [FiltrosEndpoint::class . '::atender'],
        '/api/filtros/{id}' => [FiltrosEndpoint::class . '::eliminar'],
        '/api/notes' => [NotasEndpoint::class . '::atender'],
        '/api/kpis' => [KpisEndpoint::class . '::mostrar', 'lectura'],
        '/api/timeline' => [LineaTiempoEndpoint::class . '::mostrar', 'lectura'],
    ];

    /**
     * Qué interruptor lleva cada manejador de la API (ver InterruptoresApi). Además, todo cuelga de `gen.backoffice`.
     * Los que no figuran aquí (usuarios, grupos y tipos de acción) son la base del backoffice: solo los apaga
     * `gen.backoffice`. pruebas/php/interruptores-test.php exige decidirlo para cada manejador nuevo.
     *
     * `gen.backoffice:comparacion` no apaga una ruta: la comparación con el universo viaja dentro de la respuesta de
     * LineaTiempoEndpoint. Apagada, esa respuesta sale sin cohorte y con los deltas en null (InterruptoresApi::encendida).
     */
    public const INTERRUPTORES = [
        LineaTiempoEndpoint::class . '::mostrar' => 'gen.backoffice:flujo',
        KpisEndpoint::class . '::mostrar' => 'gen.backoffice:kpis',
        AlertasEndpoint::class . '::mostrar' => 'gen.backoffice:alertas',
        AlertasConfigEndpoint::class . '::atender' => 'gen.backoffice:alertas',
        FiltrosEndpoint::class . '::atender' => 'gen.backoffice:filtros',
        FiltrosEndpoint::class . '::eliminar' => 'gen.backoffice:filtros',
        NotasEndpoint::class . '::atender' => 'gen.bak-notas',
    ];

    /**
     * La ruta de la tabla que corresponde a $path (idéntica, sin nada antes ni después), o null si no hay ninguna.
     *
     * @return array{handler:callable-string,args:int[],sesion:bool,lectura:bool}|null
     */
    public static function resolver(string $path): ?array
    {
        foreach (self::RUTAS as $patron => $entrada) {
            // {id}: hasta 9 cifras, para que entre en el INTEGER de PostgreSQL (uno más largo daba un 500, no un 404).
            // La D evita que `$` acepte un salto de línea final: "/api/users\n" no es "/api/users".
            $regex = '#^' . str_replace('\{id\}', '(\d{1,9})', preg_quote($patron, '#')) . '$#D';
            if (preg_match($regex, $path, $coincidencias) === 1) {
                return [
                    'handler' => $entrada[0],
                    'args' => array_map('intval', array_slice($coincidencias, 1)),
                    'sesion' => in_array('sesion', $entrada, true),
                    'lectura' => in_array('lectura', $entrada, true),
                ];
            }
        }
        return null;
    }
}
