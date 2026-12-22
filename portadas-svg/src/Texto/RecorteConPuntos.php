<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/** Un texto acortado con «…» hasta que cabe. */
final class RecorteConPuntos
{
    /**
     * Acorta `texto` hasta que, con «…» al final, cabe. Si ya cabe con los puntos puestos, no le quita nada:
     * los puntos solo avisan de que el texto sigue.
     *
     * @param callable(string): bool $cabe
     */
    public static function de(string $texto, callable $cabe): string
    {
        $letras = mb_str_split($texto);
        for ($largo = count($letras); $largo >= 1; $largo--) {
            $candidato = rtrim(implode('', array_slice($letras, 0, $largo))) . '…';
            if ($cabe($candidato)) {
                return $candidato;
            }
        }

        return '…';
    }
}
