<?php

declare(strict_types=1);

namespace App\Cli\Persona;

use App\Cli\Opciones;

/**
 * Lo que dice la línea de comandos de bin/persona.php, ya leído y comprobado (la sintaxis está en el comentario de
 * ese script). Si no vale no hay objeto: `leer()` devuelve el texto que el script escribe en STDERR y sale con 2.
 */
final class Argumentos
{
    public const USO = "Uso: php bin/persona.php acceso <id>\n"
        . "     php bin/persona.php resumen <id>\n"
        . "     php bin/persona.php suprimir <id> [--pedido=N] [--confirmar]\n"
        . "     php bin/persona.php rectificar <id> <tabla.columna>=<valor> [--suceso=N] [--pedido=N] [--confirmar]\n"
        . "     php bin/persona.php rectificacion <id> <tabla.columna> [--pedido=N]\n"
        . "     php bin/persona.php entrega <id> [--dias=7] | entrega <id> --revocar\n"
        . "     php bin/persona.php reaplicar [--confirmar]\n";

    /** Las órdenes que llevan el id de una persona (reaplicar no lleva). */
    private const CON_ID = ['acceso', 'resumen', 'suprimir', 'rectificar', 'rectificacion', 'entrega'];

    /**
     * @param int $id el de la persona; 0 solo en reaplicar, que no lleva
     * @param string|null $que el campo (`tabla.columna`) de rectificacion, o `tabla.columna=valor` de rectificar
     */
    private function __construct(
        public readonly string $orden,
        public readonly int $id,
        public readonly bool $confirmar,
        public readonly ?int $pedido,
        public readonly ?string $que,
        public readonly ?int $dias,
        public readonly bool $revocar,
        public readonly ?int $suceso,
    ) {
    }

    /**
     * @param array<int, string> $argv el argv del script, con su nombre en [0]
     * @return self|string el objeto, o el texto de uso para STDERR
     */
    public static function leer(array $argv): self|string
    {
        $orden = $argv[1] ?? '';
        $confirmar = $revocar = false;
        $pedido = $id = $dias = $suceso = $que = null;
        foreach (array_slice($argv, 2) as $argumento) {
            if ($argumento === '--confirmar') {
                $confirmar = true;
            } elseif (($numero = Opciones::entero($argumento, 'pedido')) !== null && in_array($orden, ['suprimir', 'rectificar', 'rectificacion'], true)) {
                $pedido = $numero;
            } elseif (($numero = Opciones::entero($argumento, 'dias')) !== null && $orden === 'entrega') {
                $dias = $numero;
            } elseif ($argumento === '--revocar' && $orden === 'entrega') {
                $revocar = true;
            } elseif (($numero = Opciones::entero($argumento, 'suceso')) !== null && $orden === 'rectificar') {
                $suceso = $numero;
            } elseif ($id === null && ctype_digit($argumento) && in_array($orden, self::CON_ID, true)) {
                $id = (int)$argumento;
            } elseif (in_array($orden, ['rectificar', 'rectificacion'], true) && $id !== null && $que === null) {
                $que = $argumento;
            } else {
                return self::USO;
            }
        }
        $necesitaId = in_array($orden, self::CON_ID, true);
        $mal = !in_array($orden, [...self::CON_ID, 'reaplicar'], true) || $necesitaId !== ($id !== null)
            || (in_array($orden, ['acceso', 'resumen', 'rectificacion', 'entrega'], true) && $confirmar)
            || in_array($orden, ['rectificar', 'rectificacion'], true) !== ($que !== null)
            || ($orden === 'rectificar' && !str_contains((string)$que, '='))
            || ($revocar && $dias !== null);

        return $mal ? self::USO : new self($orden, $id ?? 0, $confirmar, $pedido, $que, $dias, $revocar, $suceso);
    }
}
