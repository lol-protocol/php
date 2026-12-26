<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Lineas;

/**
 * De las líneas sueltas de un PDF a párrafos y capítulos, por dónde están y cómo son de altas:
 *  - fuera los encabezados, los pies, los números de página y las líneas del índice (ver AdornosDePagina);
 *  - un párrafo empieza con sangría, tras un espacio más alto que el normal o cuando la línea de antes terminó corta y con punto;
 *  - una línea corta con letra más grande que la del texto es el título de un capítulo;
 *  - un párrafo que sigue en la página siguiente se une, y también la palabra cortada con guion al final de una línea.
 *
 * @phpstan-import-type Renglon from PaginasDePdf
 * @phpstan-import-type Parrafo from DocumentoATexto
 */
final class ParrafosDePdf
{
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
        $paginas = AdornosDePagina::quitar($paginas);
        $todas = array_merge(...$paginas);
        if ($todas === []) {
            return [];
        }
        $alto = self::elMasComun(array_column($todas, 'alto'));
        $parrafos = [];
        $anterior = null;
        foreach ($paginas as $lineas) {
            $margenes = self::margenes($lineas);
            $deOtraPagina = true;
            foreach ($lineas as $linea) {
                $clase = self::esTitulo($linea, $alto) ? DocumentoATexto::CAPITULO : DocumentoATexto::TEXTO;
                $ultimo = count($parrafos) - 1;
                $empieza = $anterior === null || $parrafos[$ultimo]['clase'] !== $clase || ($clase === DocumentoATexto::CAPITULO
                    ? self::empiezaTitulo($linea, $anterior, $deOtraPagina)
                    : self::empiezaParrafo($linea, $anterior, $margenes, $deOtraPagina));
                if (!$empieza) {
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
     * Si una línea es corta y de letra más grande que la del texto.
     *
     * @param Renglon $linea
     */
    private static function esTitulo(array $linea, float $altoDelTexto): bool
    {
        return $linea['alto'] >= $altoDelTexto * self::LETRA_DE_TITULO && mb_strlen($linea['texto']) <= self::LARGO_DE_TITULO;
    }

    /**
     * Si es otro título y no la segunda línea del anterior, que va cerca y en la misma página.
     *
     * @param Renglon $linea
     * @param Renglon $anterior
     */
    private static function empiezaTitulo(array $linea, array $anterior, bool $deOtraPagina): bool
    {
        return $deOtraPagina || $linea['y'] - $anterior['y'] >= $linea['alto'] * 3;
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
        foreach ($lineas as $linea) {
            $porBloque[$linea['bloque']][] = $linea;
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
        $veces = array_count_values(array_map(static fn (float $valor): string => (string) (round($valor * 2) / 2), $valores));
        arsort($veces);
        return (float) array_key_first($veces);
    }
}
