<?php

declare(strict_types=1);

namespace PersonasEspeciales;

/**
 * Coincidencias de apellido con las personas excluidas, para que una persona revise.
 *
 * Esto NO oculta a nadie: marca posibles homónimos o familiares para que alguien los
 * revise. Ocultar por apellido tendría falsos positivos (una familia entera), así que
 * la decisión queda en una persona.
 *
 * Regla: dos apellidos coinciden si, normalizados, son iguales y tienen al menos
 * MINIMO letras. Sin coincidencia fonética ni difusa en esta versión: cada una agrega
 * falsos positivos y se decide aparte.
 */
final class Coincidencias
{
    public const MINIMO = 3;

    /** Las formas del apóstrofo: ', ’, ‘, `, ´, ʼ (modificador) y ʻ (okina). */
    private const APOSTROFOS = ["'", "\u{2019}", "\u{2018}", '`', "\u{B4}", "\u{2BC}", "\u{2BB}"];

    /** Minúsculas, sin tildes ni signos, con espacios simples. */
    public static function normalizar(string $apellido): string
    {
        $texto = mb_strtolower(trim($apellido), 'UTF-8');
        $texto = str_replace('ß', 'ss', LetrasLatinas::sinMarcas($texto));
        // Una tilde descompuesta («e» + U+0301, como la dan algunos teclados y sistemas) se quita igual que
        // la precompuesta («é»). Solo detrás de una letra latina: en otros alfabetos las marcas son parte de
        // la palabra, y quitarlas juntaría apellidos distintos.
        $texto = (string) preg_replace('/\p{Latin}\K\p{Mn}+/u', '', $texto);
        // El apóstrofo se borra («O'Brien» es «OBrien») en cualquiera de sus formas; lo demás que no sea
        // letra separa palabras («Sánchez-Vidal» es «sanchez vidal»). \p{L} conserva las letras de otros
        // alfabetos, y \p{M} las marcas que les quedan, para que no partan la palabra con un espacio.
        $texto = str_replace(self::APOSTROFOS, '', $texto);
        $texto = (string) preg_replace('/[^\p{L}\p{M} ]+/u', ' ', $texto);
        $texto = (string) preg_replace('/\s+/', ' ', $texto);

        return trim($texto);
    }

    /** ¿Coincide con alguno de los apellidos excluidos? Ver la regla en la descripción de la clase. */
    public static function coincide(string $apellido, string $apellidoExcluido): bool
    {
        $a = self::normalizar($apellido);
        $b = self::normalizar($apellidoExcluido);

        return mb_strlen($a, 'UTF-8') >= self::MINIMO && $a === $b;
    }

    /**
     * Índices de los apellidos excluidos que coinciden con el apellido consultado.
     * Vacío si no hay ninguno. No dice nada de quién está en el registro.
     *
     * @param list<string> $apellidosExcluidos
     * @return list<int>
     */
    public static function indicesCoincidentes(string $apellido, array $apellidosExcluidos): array
    {
        $indices = [];
        foreach ($apellidosExcluidos as $i => $excluido) {
            if (self::coincide($apellido, $excluido)) {
                $indices[] = $i;
            }
        }

        return $indices;
    }
}
