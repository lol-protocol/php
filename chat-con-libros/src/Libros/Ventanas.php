<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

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
    /**
     * Las oraciones de un texto. Corta después de «. ? ! …» (y de las comillas o paréntesis de
     * cierre, que se quedan con su oración) cuando sigue un espacio y una mayúscula, un signo de apertura o una raya de diálogo; y
     * en chino y japonés, después de «。！？» (y de la comilla de cierre «」』”）»), que no llevan espacio.
     *
     * @return list<string>
     */
    public static function oraciones(string $texto): array
    {
        $partes = preg_split(
            '/(?<=[.?!…])\s+(?=[\p{Lu}¿¡«"“‘„(—–-])|(?<=[.?!…][»"”’)\]])\s+(?=[\p{Lu}¿¡«"“‘„(—–-])|(?<=[。！？]|[。！？][」』”）])(?![」』”）。！？])(?=\S)/u',
            Lineas::recortar($texto),
            -1,
            PREG_SPLIT_NO_EMPTY,
        ) ?: [];
        return array_values(array_filter(
            array_map(Lineas::recortar(...), $partes),
            static fn (string $s): bool => $s !== '',
        ));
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
        foreach ($parrafos as $p) {
            if ($pendiente !== null && $pendiente['capitulo'] === $p['capitulo']) {
                $p = ['capitulo' => $p['capitulo'], 'texto' => $pendiente['texto'] . ' ' . $p['texto']];
            } elseif ($pendiente !== null) {
                $salida[] = $pendiente;
            }
            $pendiente = null;
            if (mb_strlen($p['texto']) < $corto) {
                $pendiente = $p;
                continue;
            }
            $salida[] = $p;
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
        foreach (self::unirCortos($parrafos, $corto) as $p) {
            $o = self::oraciones($p['texto']);
            if (count($o) <= $tamano) {
                $ventanas[] = $p;
                continue;
            }
            for ($k = 0; $k < count($o); $k += $paso) {
                $ventanas[] = ['capitulo' => $p['capitulo'], 'texto' => implode(' ', array_slice($o, $k, $tamano))];
                if ($k + $tamano >= count($o)) {
                    break;
                }
            }
        }
        return $ventanas;
    }
}
