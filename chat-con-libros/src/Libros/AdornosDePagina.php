<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

/**
 * Lo que un PDF trae en sus páginas y no es texto del libro: los encabezados y pies que se repiten, los números de página y las líneas
 * del índice («Capítulo 1 ….. 5»).
 *
 * @phpstan-import-type Renglon from PaginasDePdf
 */
final class AdornosDePagina
{
    /** Cuántas veces, al menos, se repite una línea para ser un encabezado o un pie. */
    private const REPETIDA = 3;

    /** Si es corta, hasta cuántas páginas puede haber entre una vez y la otra: «—No.» arriba de tres páginas lejanas es un diálogo. */
    private const PAGINAS_DE_DISTANCIA = 4;
    private const CORTA = 25;

    /** Un número de página, con sus adornos («- 12 -») o en romanos («xii»). */
    private const NUMERO = '/^(?:\P{L}*\d+\P{L}*|[ivxl]+)$/u';

    /** Una línea del índice impreso: puntos y el número de página. */
    private const DEL_INDICE = '/(?:\.\s?){4,}\s*[\divxlc]+$/iu';

    /**
     * @param list<list<Renglon>> $paginas
     * @return list<list<Renglon>>
     */
    public static function quitar(array $paginas): array
    {
        $repetidos = self::repetidos($paginas);
        $limpias = [];
        foreach ($paginas as $lineas) {
            $orillas = self::orillas($lineas);
            $limpias[] = array_values(array_filter(
                $lineas,
                static fn (array $l, int $i): bool => !(isset($orillas[$i]) && self::esDeOrilla($l['texto'], $repetidos))
                    && preg_match(self::DEL_INDICE, $l['texto']) !== 1,
                ARRAY_FILTER_USE_BOTH,
            ));
        }
        return $limpias;
    }

    /**
     * Si una línea de arriba o de abajo es un número de página o se repite. «Capítulo 3» es un título, aunque «Capítulo #» se repita.
     *
     * @param array<string,true> $repetidos
     */
    private static function esDeOrilla(string $texto, array $repetidos): bool
    {
        return preg_match(self::NUMERO, $texto) === 1
            || (isset($repetidos[self::sinNumeros($texto)]) && !EtiquetasDeLibro::abreCapitulo($texto));
    }

    /**
     * Las líneas de arriba y de abajo que se repiten en páginas cercanas, sin sus números.
     *
     * @param list<list<Renglon>> $paginas
     * @return array<string,true>
     */
    private static function repetidos(array $paginas): array
    {
        $ultima = $veces = $repetidos = [];
        foreach ($paginas as $pagina => $lineas) {
            foreach (array_unique(array_map(self::sinNumeros(...), array_column(self::orillas($lineas), 'texto'))) as $texto) {
                $cerca = isset($ultima[$texto]) && ($pagina - $ultima[$texto] <= self::PAGINAS_DE_DISTANCIA || mb_strlen($texto) > self::CORTA);
                $veces[$texto] = $cerca ? $veces[$texto] + 1 : 1;
                $ultima[$texto] = $pagina;
                if ($veces[$texto] >= self::REPETIDA) {
                    $repetidos[$texto] = true;
                }
            }
        }
        return $repetidos;
    }

    /**
     * La línea de más arriba y la de más abajo de una página, por su índice.
     *
     * @param list<Renglon> $lineas
     * @return array<int,Renglon>
     */
    private static function orillas(array $lineas): array
    {
        if ($lineas === []) {
            return [];
        }
        $alturas = array_column($lineas, 'y');
        [$arriba, $abajo] = [min($alturas), max($alturas)];
        return array_filter($lineas, static fn (array $l): bool => $l['y'] - $arriba < 2.0 || $abajo - $l['y'] < 2.0);
    }

    private static function sinNumeros(string $texto): string
    {
        return (string) preg_replace('/\d+/', '#', $texto);
    }
}
