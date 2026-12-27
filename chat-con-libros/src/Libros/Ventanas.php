<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;

/**
 * Parte los párrafos de un libro largo en ventanas de unas pocas oraciones que se solapan.
 *
 * En un libro con párrafos de una página, un párrafo gana la búsqueda solo por tener muchas
 * palabras, y la respuesta tiene que mostrar el trozo que importa. Cada ventana conserva el
 * capítulo de su párrafo. La versión en Java (Ventanas.java) parte igual: lo comprueba pruebas/datos/vectores-largo.tsv.
 *
 * @phpstan-import-type Pasaje from Libro
 */
final class Ventanas
{
    /** Cuántos bytes del final bastan para reconocer una abreviatura: la más larga con perfil, con su punto, ocupa bastante menos. */
    public const BYTES_DE_ABREVIATURA = 40;

    /**
     * Lo que puede cerrar una oración tras su punto. «“», «‘» y ««» también: en alemán cierran („Er kam.“ y »Er kam.«), y pegados
     * a un punto no pueden abrir nada. El francés deja un espacio antes de su «»».
     */
    private const CIERRES = '»«"”“’‘)\]';

    /** Dónde termina una oración en una lengua con espacios, y en chino y japonés. */
    private const CORTE_CON_ESPACIO = '(?<=[.?!…]|[.?!…][' . self::CIERRES . ']|[.?!…]\s»)\s+(?=[\p{Lu}¿¡«"“‘„‚(—–-]|»\p{L})';
    private const CORTE_CJK = '(?<=[。！？]|[。！？][」』”）])(?![」』”）。！？])(?=\S)';

    /**
     * Las oraciones de un texto. Corta después de «. ? ! …» (y de las comillas o paréntesis de
     * cierre, que se quedan con su oración) cuando sigue un espacio y una mayúscula, un signo de apertura o una raya de diálogo; y
     * en chino y japonés, después de «。！？» (y de la comilla de cierre «」』”）»), que no llevan espacio.
     * El punto de una abreviatura («Mr. Darcy») no corta.
     *
     * @return list<string>
     */
    public static function oraciones(string $texto): array
    {
        // El corte de chino y japonés obliga a mirar entre cada dos letras: solo se busca si el texto trae uno de sus signos.
        $conCjk = str_contains($texto, '。') || str_contains($texto, '！') || str_contains($texto, '？');
        $corte = '/' . self::CORTE_CON_ESPACIO . ($conCjk ? '|' . self::CORTE_CJK : '') . '/u';
        $partes = preg_split($corte, Lineas::recortar($texto), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $oraciones = [];
        $sigue = false;
        foreach ($partes as $parte) {
            $parte = Lineas::recortar($parte);
            if ($parte === '') {
                continue;
            }
            if ($sigue) {
                $oraciones[count($oraciones) - 1] .= ' ' . $parte;
            } else {
                $oraciones[] = $parte;
            }
            $sigue = self::terminaEnAbreviatura($parte);
        }
        return $oraciones;
    }

    /** Si el punto con que termina el texto es de una abreviatura (ver abreviaturaAlFinal). */
    private static function terminaEnAbreviatura(string $texto): bool
    {
        if (!str_ends_with($texto, '.')) {
            return false;
        }
        // Se mira solo el final, desde el comienzo de una letra (no de un byte de en medio).
        $desde = max(0, strlen($texto) - self::BYTES_DE_ABREVIATURA);
        while ((ord($texto[$desde]) & 0xC0) === 0x80) {
            $desde++;
        }
        return preg_match(self::abreviaturaAlFinal(), $texto, $m, 0, $desde) === 1;
    }

    /**
     * Un texto que termina en una abreviatura («Mr.», «Sra.») de cualquier idioma con perfil o en una inicial («E. Gardiner»):
     * su punto no cierra la oración. La «I» no cuenta: en inglés es una palabra («It was I. He left.»).
     */
    private static function abreviaturaAlFinal(): string
    {
        static $patron = null;
        if ($patron === null) {
            $todas = array_merge(...array_map(static fn (Idioma $i): array => $i->frases('abreviaturas'), Idioma::todos()));
            $patron = '/(?<![\p{L}\p{M}\p{N}])(?:(?!I)\p{Lu}|' . implode('|', array_unique($todas)) . ')\.$/Du';
        }
        return $patron;
    }

    /**
     * Un párrafo de menos de $corto caracteres («Y dijo él:», «—preguntó ella.»)
     * se une con el siguiente del mismo capítulo: solo no dice nada y, con el peso del título,
     * ganaría la búsqueda sin tener contenido.
     *
     * @param list<Pasaje> $parrafos
     * @return list<Pasaje>
     */
    public static function unirCortos(array $parrafos, int $corto): array
    {
        if ($corto <= 0) {
            return $parrafos;
        }
        $salida = [];
        $pendiente = null;
        foreach ($parrafos as $parrafo) {
            if ($pendiente !== null && $pendiente['capitulo'] === $parrafo['capitulo']) {
                $parrafo = ['capitulo' => $parrafo['capitulo'], 'texto' => Lineas::unir([$pendiente['texto'], $parrafo['texto']])];
            } elseif ($pendiente !== null) {
                $salida[] = $pendiente;
            }
            $pendiente = null;
            if (mb_strlen($parrafo['texto']) < $corto) {
                $pendiente = $parrafo;
                continue;
            }
            $salida[] = $parrafo;
        }
        if ($pendiente !== null) {
            $salida[] = $pendiente;
        }
        return $salida;
    }

    /**
     * Ventanas de $tamano oraciones que avanzan de $tamano - $solape en $tamano - $solape. Un
     * párrafo con $tamano oraciones o menos es una sola ventana.
     *
     * @param list<Pasaje> $parrafos
     * @return list<Pasaje>
     */
    public static function partir(array $parrafos, int $tamano, int $solape, int $corto = 0): array
    {
        $tamano = max(1, $tamano);
        $paso = max(1, $tamano - $solape);
        $ventanas = [];
        foreach (self::unirCortos($parrafos, $corto) as $parrafo) {
            $oraciones = self::oraciones($parrafo['texto']);
            if (count($oraciones) <= $tamano) {
                $ventanas[] = $parrafo;
                continue;
            }
            for ($desde = 0; $desde < count($oraciones); $desde += $paso) {
                $ventanas[] = ['capitulo' => $parrafo['capitulo'], 'texto' => Lineas::unir(array_slice($oraciones, $desde, $tamano))];
                if ($desde + $tamano >= count($oraciones)) {
                    break;
                }
            }
        }
        return $ventanas;
    }
}
