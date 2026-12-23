<?php

declare(strict_types=1);

namespace App\Cli\Solicitudes;

use App\Cli\Opciones;
use App\Repositories\Genealogy\SolicitudRepository;
use App\Support\Nucleo\Config;

/**
 * Lo que dice la línea de comandos de bin/solicitudes.php, ya leído y comprobado. Si no vale no hay objeto:
 * `leer()` devuelve el texto que el script escribe en STDERR y sale con 2.
 */
final class Argumentos
{
    public const USO = "Uso: php bin/solicitudes.php [--ver=N | --atender=N [--nota=TEXTO] | --rechazar=N [--nota=TEXTO] | --depurar [--meses=12] | --solo-nuevas]\n";

    /** @param string|null $accion ver, atender, rechazar, depurar o nuevas; null es el listado de las que esperan */
    private function __construct(
        public readonly ?string $accion,
        public readonly ?int $numero,
        public readonly ?string $nota,
        public readonly int $meses,
    ) {
    }

    /**
     * @param array<int, string> $argv
     * @return self|string el objeto, o el texto de error para STDERR
     */
    public static function leer(array $argv): self|string
    {
        $accion = $numero = $nota = null;
        $meses = Config::getInt('SOLICITUD_CONSERVAR_MESES', SolicitudRepository::CONSERVAR_MESES);
        foreach (array_slice($argv, 1) as $argumento) {
            if (preg_match('/^--(ver|atender|rechazar)=(\d+)$/', $argumento, $m) === 1 && $accion === null) {
                [$accion, $numero] = [$m[1], (int)$m[2]];
            } elseif ($argumento === '--depurar' && $accion === null) {
                $accion = 'depurar';
            } elseif ($argumento === '--solo-nuevas' && $accion === null) {
                $accion = 'nuevas';
            } elseif (($texto = Opciones::valor($argumento, 'nota')) !== null) {
                $nota = trim($texto);
            } elseif (($cantidad = Opciones::entero($argumento, 'meses')) !== null) {
                // Con nombre propio: $numero es el de la solicitud, y --atender=5 --meses=3 cerraría la 3.
                $meses = $cantidad;
            } else {
                return self::USO;
            }
        }
        if (($nota !== null && !in_array($accion, ['atender', 'rechazar'], true)) || $meses < 1 || $meses > 240) {
            return self::USO . "--nota va con --atender o --rechazar; la conservación es un número de meses de 1 a 240.\n";
        }
        if ($accion === 'nuevas' && count($argv) > 2) {
            return self::USO . "--solo-nuevas va sola: es el aviso de lo que llegó, sin listado, cierre ni depuración.\n";
        }
        if ($accion === null && count($argv) > 1) {
            return self::USO;
        }

        return new self($accion, $numero, $nota, $meses);
    }
}
