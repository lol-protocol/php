<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Lineas;

/**
 * De las líneas sueltas de un PDF a párrafos y capítulos, por dónde están y cómo son de altas:
 *  - fuera lo que se repite arriba y abajo de las páginas, los números de página y las líneas del índice («Capítulo 1 ….. 5»);
 *  - un párrafo empieza con sangría, tras un espacio más alto que el normal o cuando la línea de antes terminó corta y con punto;
 *  - una línea corta con letra más grande que la del texto es el título de un capítulo;
 *  - un párrafo que sigue en la página siguiente se une, y también la palabra cortada con guion al final de una línea.
 *
 * @phpstan-import-type Renglon from PaginasDePdf
 * @phpstan-import-type Parrafo from DocumentoATexto
 */
final class ParrafosDePdf
{
    /** En cuántas páginas, al menos, se repite una línea para ser un encabezado o un pie. */
    private const REPETIDA = 3;

    /** Cuántas veces más alta que la del texto es la letra de un título, y cuántas letras tiene como mucho. */
    private const LETRA_DE_TITULO = 1.15;
    private const LARGO_DE_TITULO = 120;

    /** Un final de oración, con sus comillas o paréntesis de cierre. */
    private const FIN_DE_ORACION = '/[.?!…:。．！？：][»"”’)\]」』]*$/u';

    /**
     * @param list<list<Renglon>> $paginas
     * @return list<Parrafo>
     */
    public static function armar(array $paginas): array
    {
        $paginas = self::sinEncabezadosNiPies($paginas);
        $todas = array_merge(...$paginas);
        if ($todas === []) {
            return [];
        }
        $alto = self::elMasComun(array_column($todas, 'alto'));
        $parrafos = [];
        $anterior = null;
        foreach ($paginas as $lineas) {
            $margen = self::margenes($lineas);
            $deOtraPagina = true;
            foreach ($lineas as $linea) {
                $clase = $linea['alto'] >= $alto * self::LETRA_DE_TITULO && mb_strlen($linea['texto']) <= self::LARGO_DE_TITULO
                    ? DocumentoATexto::CAPITULO : DocumentoATexto::TEXTO;
                $ultimo = count($parrafos) - 1;
                $sigue = $anterior !== null && $parrafos[$ultimo]['clase'] === $clase && ($clase === DocumentoATexto::CAPITULO
                    ? !$deOtraPagina && $linea['y'] - $anterior['y'] < $linea['alto'] * 3
                    : !self::empiezaParrafo($linea, $anterior, $margen, $deOtraPagina));
                if ($sigue) {
                    $parrafos[$ultimo]['texto'] = self::unir($parrafos[$ultimo]['texto'], $linea['texto']);
                } else {
                    $parrafos[] = ['clase' => $clase, 'texto' => $linea['texto']];
                }
                $anterior = $linea;
                $deOtraPagina = false;
            }
        }
        return $parrafos;
    }

    /**
     * @param Renglon $linea
     * @param Renglon $anterior
     * @param array<int,array{desde:float, hasta:float}> $margenes los de cada bloque de la página
     */
    private static function empiezaParrafo(array $linea, array $anterior, array $margenes, bool $deOtraPagina): bool
    {
        $margen = $margenes[$linea['bloque']];
        $cerrada = preg_match(self::FIN_DE_ORACION, $anterior['texto']) === 1;
        $sangria = $linea['x'] - $margen['desde'];
        if (EtiquetasDeLibro::abreCapitulo($linea['texto']) && ($deOtraPagina || $cerrada)) {
            return true;
        }
        if ($deOtraPagina || $linea['y'] < $anterior['y']) { // otra página u otra columna
            return $cerrada && ($sangria > $linea['alto'] * 0.5 || preg_match('/^\p{Ll}/u', $linea['texto']) !== 1);
        }
        $salto = $linea['y'] - $anterior['y'];
        $corta = $anterior['hasta'] < $margen['hasta'] - ($margen['hasta'] - $margen['desde']) * 0.15;
        return $salto > $linea['alto'] * 1.45
            || $sangria > $linea['alto'] * 0.5
            || ($cerrada && $corta);
    }

    /**
     * Dónde empiezan y terminan las líneas de cada bloque. Un bloque de una o dos líneas no lo dice: vale el de la página si caen dentro.
     *
     * @param list<Renglon> $lineas
     * @return array<int,array{desde:float, hasta:float}>
     */
    private static function margenes(array $lineas): array
    {
        $porBloque = [];
        foreach ($lineas as $l) {
            $porBloque[$l['bloque']][] = $l;
        }
        $desdePagina = $lineas === [] ? 0.0 : self::elMasComun(array_column($lineas, 'x'));
        $hastaPagina = $lineas === [] ? 0.0 : max(array_column($lineas, 'hasta'));
        $margenes = [];
        foreach ($porBloque as $bloque => $suyas) {
            $desde = min(array_column($suyas, 'x'));
            $hasta = max(array_column($suyas, 'hasta'));
            $dentro = count($suyas) < 3 && $desde >= $desdePagina && $desde - $desdePagina < $suyas[0]['alto'] * 4;
            $margenes[$bloque] = $dentro ? ['desde' => $desdePagina, 'hasta' => $hastaPagina] : ['desde' => $desde, 'hasta' => $hasta];
        }
        return $margenes;
    }

    /**
     * @param list<list<Renglon>> $paginas
     * @return list<list<Renglon>>
     */
    private static function sinEncabezadosNiPies(array $paginas): array
    {
        $veces = [];
        foreach ($paginas as $lineas) {
            foreach (array_unique(array_map(self::sinNumeros(...), array_column(self::orillas($lineas), 'texto'))) as $texto) {
                $veces[$texto] = ($veces[$texto] ?? 0) + 1;
            }
        }
        $limpias = [];
        foreach ($paginas as $lineas) {
            $orillas = array_keys(self::orillas($lineas));
            $quedan = [];
            foreach ($lineas as $i => $l) {
                $enOrilla = in_array($i, $orillas, true);
                $patron = self::sinNumeros($l['texto']);
                // «Capítulo 3» arriba de una página es un título, aunque «Capítulo #» se repita.
                $repetida = $enOrilla && $veces[$patron] >= self::REPETIDA && !EtiquetasDeLibro::abreCapitulo($l['texto']);
                $numero = $enOrilla && preg_match('/^\P{L}*\d+\P{L}*$/u', $l['texto']) === 1;
                if (!$repetida && !$numero && preg_match('/(?:\.\s?){4,}\s*[\divxlc]+$/iu', $l['texto']) !== 1) {
                    $quedan[] = $l;
                }
            }
            $limpias[] = $quedan;
        }
        return $limpias;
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
        return array_filter($lineas, static fn (array $l): bool => abs($l['y'] - min($alturas)) < 2.0 || abs($l['y'] - max($alturas)) < 2.0);
    }

    private static function sinNumeros(string $texto): string
    {
        return (string) preg_replace('/\d+/', '#', $texto);
    }

    /** Une dos líneas: «cami-» y «no» son «camino». */
    private static function unir(string $texto, string $linea): string
    {
        if (preg_match('/\p{Ll}[-\x{00AD}\x{2010}]$/u', $texto) === 1 && preg_match('/^\p{Ll}/u', $linea) === 1) {
            return mb_substr($texto, 0, -1) . $linea;
        }
        return Lineas::unir([$texto, $linea]);
    }

    /**
     * El valor que más se repite, redondeado a medio punto.
     *
     * @param non-empty-list<float> $valores
     */
    private static function elMasComun(array $valores): float
    {
        $veces = array_count_values(array_map(static fn (float $v): string => (string) (round($v * 2) / 2), $valores));
        arsort($veces);
        return (float) array_key_first($veces);
    }
}
