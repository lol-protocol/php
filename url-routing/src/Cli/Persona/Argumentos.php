<?php

declare(strict_types=1);

namespace App\Cli\Persona;

/**
 * Lo que dice la línea de comandos de bin/persona.php, ya leído y comprobado: la orden y sus opciones.
 * Una combinación que no tiene sentido (una orden sin id, --confirmar donde no cabe, --revocar con --dias)
 * no da un objeto sino null, y el script contesta con el uso y el código 2.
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

    /** Las órdenes que llevan el id de una persona. */
    private const CON_ID = ['acceso', 'resumen', 'suprimir', 'rectificar', 'rectificacion', 'entrega'];

    private function __construct(
        public readonly string $orden,
        public readonly ?int $id,
        public readonly ?string $que,
        public readonly ?int $pedido,
        public readonly ?int $dias,
        public readonly ?int $suceso,
        public readonly bool $revocar,
        public readonly bool $confirmar,
    ) {
    }

    /**
     * @param array<int, string> $argv
     * @return self|null null cuando la línea no es válida
     */
    public static function leer(array $argv): ?self
    {
        $orden = $argv[1] ?? '';
        $confirmar = $revocar = false;
        $pedido = $id = $que = $dias = $suceso = null;
        foreach (array_slice($argv, 2) as $argumento) {
            if ($argumento === '--confirmar') {
                $confirmar = true;
            } elseif (preg_match('/^--pedido=(\d+)$/', $argumento, $m) === 1 && in_array($orden, ['suprimir', 'rectificar', 'rectificacion'], true)) {
                $pedido = (int)$m[1];
            } elseif (preg_match('/^--dias=(\d+)$/', $argumento, $m) === 1 && $orden === 'entrega') {
                $dias = (int)$m[1];
            } elseif ($argumento === '--revocar' && $orden === 'entrega') {
                $revocar = true;
            } elseif (preg_match('/^--suceso=(\d+)$/', $argumento, $m) === 1 && $orden === 'rectificar') {
                $suceso = (int)$m[1];
            } elseif ($id === null && ctype_digit($argumento) && in_array($orden, self::CON_ID, true)) {
                $id = (int)$argumento;
            } elseif (in_array($orden, ['rectificar', 'rectificacion'], true) && $id !== null && $que === null) {
                $que = $argumento;
            } else {
                return null;
            }
        }

        $incoherente = !in_array($orden, [...self::CON_ID, 'reaplicar'], true)
            || in_array($orden, self::CON_ID, true) !== ($id !== null)
            || (in_array($orden, ['acceso', 'resumen', 'rectificacion', 'entrega'], true) && $confirmar)
            || in_array($orden, ['rectificar', 'rectificacion'], true) !== ($que !== null)
            || ($orden === 'rectificar' && !str_contains((string)$que, '='))
            || ($revocar && $dias !== null);

        return $incoherente ? null : new self($orden, $id, $que, $pedido, $dias, $suceso, $revocar, $confirmar);
    }
}
