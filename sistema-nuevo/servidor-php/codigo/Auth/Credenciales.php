<?php

declare(strict_types=1);

namespace SistemaNuevo\Auth;

use PDO;
use SistemaNuevo\Datos\AlmacenAdministradores;

/** Verificar usuario y contraseña contra la tabla de administradores. */
final class Credenciales
{
    /**
     * Hash bcrypt válido pero que no corresponde a ninguna cuenta real: si el
     * usuario no existe, self::verificar() igual corre password_verify()
     * contra esto en vez de cortar antes, para que el tiempo de respuesta no filtre
     * qué usuarios existen (antes, con el único usuario hardcodeado en credenciales.php,
     * ese mismo rol lo cumplía comparar el username con hash_equals()).
     */
    public const HASH_DUMMY = '$2y$12$5oCNuEG9IhDV77jb03nkXOiEpNTSb2cgl4.G.FvSbzC9t.3au48xC';

    public static function verificar(PDO $pdo, string $username, string $password): bool
    {
        $claveHash = (new AlmacenAdministradores($pdo))->claveHash($username);
        return password_verify($password, $claveHash ?? self::HASH_DUMMY);
    }
}
