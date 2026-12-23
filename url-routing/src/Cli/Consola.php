<?php

declare(strict_types=1);

namespace App\Cli;

/**
 * Lo que dicen los scripts de bin/ cuando algo sale mal: el texto va a STDERR y el código de salida es el que cron o
 * quien lo corre mira (1: no se pudo hacer; 2: mal uso o base de datos no lista). Un solo lugar para los dos.
 */
final class Consola
{
    public const FALLO = 1;

    public const USO = 2;

    /** Escribe `$texto` en STDERR y devuelve `$codigo`, para `return Consola::error(...)`. */
    public static function error(string $texto, int $codigo = self::FALLO): int
    {
        fwrite(STDERR, $texto);

        return $codigo;
    }

    /** Escribe `$texto` en STDERR y termina el script con `$codigo`. */
    public static function salir(string $texto, int $codigo = self::FALLO): never
    {
        exit(self::error($texto, $codigo));
    }

    /**
     * Lo que devuelve `Argumentos::leer()`: el objeto con lo leído, o el texto de uso. Si es el texto, lo escribe y
     * termina con 2.
     *
     * @template T of object
     * @param T|string $leido
     * @return T
     */
    public static function oUso(object|string $leido): object
    {
        return is_string($leido) ? self::salir($leido, self::USO) : $leido;
    }

    /** «1 pedido» o «3 pedidos»: la frase que toca a $n, con `%d` donde va el número. */
    public static function cuantos(int $n, string $uno, string $varios): string
    {
        return sprintf($n === 1 ? $uno : $varios, $n);
    }

    /** La base de datos no está al día: el mismo aviso en todos los scripts, con lo que no se pudo leer. */
    public static function baseNoLista(string $que): never
    {
        self::salir("No se pudo leer {$que} (¿falta correr bin/migrate.php genealogy?).\n", self::USO);
    }
}
