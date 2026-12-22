<?php

declare(strict_types=1);

namespace App\Cli\PedidosRetiro;

use App\Cli\Opciones;

/**
 * Lo que dice la línea de comandos de bin/pedidos-retiro.php, ya leído y comprobado. Si no vale, no hay objeto:
 * `leer()` devuelve el texto que el script escribe en STDERR (el uso y, si hace falta, la razón) y sale con 2.
 */
final class Argumentos
{
    public const USO = "Uso: php bin/pedidos-retiro.php [--horas=24] [--ocultar [--solo-ocultados]] [--depurar [--meses=12]] | --solo-nuevos\n";

    private function __construct(
        public readonly bool $ocultar,
        public readonly bool $soloOcultados,
        public readonly int $horas,
        public readonly bool $depurar,
        public readonly bool $soloNuevos,
        public readonly int $meses,
    ) {
    }

    /**
     * @param array<int, string> $argv
     * @return self|string el objeto, o el texto de error para STDERR
     */
    public static function leer(array $argv, int $horas, int $meses): self|string
    {
        $ocultar = $soloOcultados = $depurar = $soloNuevos = false;
        foreach (array_slice($argv, 1) as $argumento) {
            if ($argumento === '--ocultar') {
                $ocultar = true;
            } elseif ($argumento === '--solo-ocultados') {
                $soloOcultados = true;
            } elseif ($argumento === '--solo-nuevos') {
                $soloNuevos = true;
            } elseif ($argumento === '--depurar') {
                $depurar = true;
            } elseif (($numero = Opciones::entero($argumento, 'meses')) !== null) {
                $meses = $numero;
            } elseif (($numero = Opciones::entero($argumento, 'horas')) !== null) {
                $horas = $numero;
            } else {
                return self::USO;
            }
        }
        if ($horas < 1 || $horas > 8760) {
            return self::USO . "El plazo es un número de horas de 1 a 8760.\n";
        }
        if ($soloOcultados && !$ocultar) {
            return self::USO . "--solo-ocultados va con --ocultar: sin ocultar nada no tendría nada que decir.\n";
        }
        if ($soloNuevos && ($ocultar || $depurar || count($argv) > 2)) {
            return self::USO . "--solo-nuevos va solo: es el aviso de lo que llegó, sin listado, ocultamiento ni depuración.\n";
        }
        if ($meses < 1 || $meses > 240) {
            return self::USO . "La conservación es un número de meses de 1 a 240.\n";
        }

        return new self($ocultar, $soloOcultados, $horas, $depurar, $soloNuevos, $meses);
    }
}
