<?php

declare(strict_types=1);

namespace App\Cli\Respaldo;

use App\Support\Nucleo\Config;

/**
 * Lo que dice la línea de comandos de bin/copias.php, ya leído y comprobado. Tiene tres modos: hacer la copia
 * (por omisión), `--vigilar` (ver que haya copias recientes) y `--verificar` (restaurar una copia y contar sus tablas).
 * Si la línea no vale no hay objeto: `leer()` devuelve el texto que el script escribe en STDERR y sale con 2.
 */
final class Argumentos
{
    public const USO = "Uso: php bin/copias.php --destino=CARPETA [--sitios=genealogy,pos] [--dias=30] [--enviar='COMANDO {archivo}'] [--cifrar-para=age1...,age1...]\n"
        . "     php bin/copias.php --destino=CARPETA --vigilar[=DIAS] [--sitios=genealogy,pos]\n"
        . "     php bin/copias.php --verificar=ARCHIVO [--identidad=CLAVE.txt]\n";

    /**
     * @param list<string> $sitios
     */
    private function __construct(
        public readonly string $destino,
        public readonly int $dias,
        public readonly string $enviar,
        public readonly string $cifrarPara,
        public readonly array $sitios,
        public readonly ?int $vigilar,
        public readonly string $verificar,
        public readonly string $identidad,
    ) {
    }

    /**
     * @param array<int, string> $argv
     * @return self|string el objeto, o el texto de error para STDERR
     */
    public static function leer(array $argv): self|string
    {
        $destino = (string)Config::get('COPIAS_DESTINO', '');
        $dias = Config::getInt('COPIAS_DIAS', 30);
        $enviar = (string)Config::get('COPIAS_ENVIAR', '');
        $cifrarPara = (string)Config::get('COPIAS_CIFRAR_PARA', '');
        $sitios = ['genealogy', 'pos'];
        $vigilar = null;
        $verificar = $identidad = '';
        $haciendoCopia = false; // una opción que solo tiene sentido al hacer la copia
        foreach (array_slice($argv, 1) as $argumento) {
            if (preg_match('/^--destino=(.+)$/s', $argumento, $m) === 1) {
                $destino = $m[1];
            } elseif (preg_match('/^--dias=(\d+)$/', $argumento, $m) === 1) {
                $dias = (int)$m[1];
                $haciendoCopia = true;
            } elseif (preg_match('/^--vigilar(?:=(\d+))?$/', $argumento, $m) === 1) {
                $vigilar = (int)($m[1] ?? 2);
            } elseif (preg_match('/^--verificar=(.+)$/s', $argumento, $m) === 1) {
                $verificar = $m[1];
            } elseif (preg_match('/^--identidad=(.+)$/s', $argumento, $m) === 1) {
                $identidad = $m[1];
            } elseif (preg_match('/^--enviar=(.+)$/s', $argumento, $m) === 1) {
                $enviar = $m[1];
                $haciendoCopia = true;
            } elseif (preg_match('/^--cifrar-para=(.+)$/s', $argumento, $m) === 1) {
                $cifrarPara = $m[1];
                $haciendoCopia = true;
            } elseif (preg_match('/^--sitios=([a-z0-9_,]+)$/', $argumento, $m) === 1) {
                $sitios = array_values(array_filter(explode(',', $m[1]), static fn(string $s): bool => $s !== ''));
            } else {
                return self::USO;
            }
        }

        $error = self::comprobar($destino, $dias, $enviar, $sitios, $vigilar, $verificar, $identidad, $haciendoCopia);

        return $error !== null
            ? self::USO . $error
            : new self($destino, $dias, $enviar, $cifrarPara, $sitios, $vigilar, $verificar, $identidad);
    }

    /**
     * @param list<string> $sitios
     * @return string|null el motivo por el que la combinación no vale, o null si vale
     */
    private static function comprobar(string $destino, int $dias, string $enviar, array $sitios, ?int $vigilar, string $verificar, string $identidad, bool $haciendoCopia): ?string
    {
        $sinDestino = "Falta la carpeta de destino (--destino o COPIAS_DESTINO).\n";
        if ($vigilar !== null || $verificar !== '') {
            if ($vigilar !== null && $verificar !== '') {
                return "--vigilar y --verificar van cada uno solo.\n";
            }
            if ($haciendoCopia) {
                return "--dias, --enviar y --cifrar-para son de hacer la copia: no van con --vigilar ni --verificar.\n";
            }
            if ($identidad !== '' && $verificar === '') {
                return "--identidad es de --verificar.\n";
            }

            return $verificar === '' && ($destino === '' || $sitios === []) ? $sinDestino : null;
        }
        if ($destino === '' || $sitios === []) {
            return $sinDestino;
        }
        if ($dias < 1 || $dias > 3650) {
            return "La conservación es un número de días de 1 a 3650.\n";
        }
        if ($enviar !== '' && !str_contains($enviar, '{archivo}')) {
            return "El comando de --enviar tiene que llevar {archivo}.\n";
        }

        return null;
    }
}
