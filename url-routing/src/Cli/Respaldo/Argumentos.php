<?php

declare(strict_types=1);

namespace App\Cli\Respaldo;

use App\Cli\Opciones;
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
            if (($texto = Opciones::valor($argumento, 'destino')) !== null) {
                $destino = $texto;
            } elseif (($numero = Opciones::entero($argumento, 'dias')) !== null) {
                $dias = $numero;
                $haciendoCopia = true;
            } elseif (preg_match('/^--vigilar(?:=(\d+))?$/', $argumento, $m) === 1) {
                $vigilar = (int)($m[1] ?? 2);
            } elseif (($texto = Opciones::valor($argumento, 'verificar')) !== null) {
                $verificar = $texto;
            } elseif (($texto = Opciones::valor($argumento, 'identidad')) !== null) {
                $identidad = $texto;
            } elseif (($texto = Opciones::valor($argumento, 'enviar')) !== null) {
                $enviar = $texto;
                $haciendoCopia = true;
            } elseif (($texto = Opciones::valor($argumento, 'cifrar-para')) !== null) {
                $cifrarPara = $texto;
                $haciendoCopia = true;
            } elseif (($texto = Opciones::valor($argumento, 'sitios', '[a-z0-9_,]+')) !== null) {
                $sitios = array_values(array_filter(explode(',', $texto), static fn(string $s): bool => $s !== ''));
            } else {
                return self::USO;
            }
        }

        $error = Combinacion::error($destino, $dias, $enviar, $sitios, $vigilar, $verificar, $identidad, $haciendoCopia);

        return $error !== null
            ? self::USO . $error
            : new self($destino, $dias, $enviar, $cifrarPara, $sitios, $vigilar, $verificar, $identidad);
    }
}
