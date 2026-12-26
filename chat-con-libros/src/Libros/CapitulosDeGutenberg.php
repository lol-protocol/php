<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Lineas;

/** Parte el cuerpo de un libro de Project Gutenberg en capítulos: un título (si lo tiene) y sus párrafos. */
final class CapitulosDeGutenberg
{
    /** Cuántas líneas, como mucho, puede tener el título de un capítulo que sigue a su encabezado. */
    private const LINEAS_DE_TITULO = 4;

    /** Un encabezado con caracteres chinos de más caracteres que esto ya trae su título («第一百二十回» es solo la etiqueta). */
    private const LARGO_ENCABEZADO_HAN = 8;

    /**
     * @param list<string> $lineas
     * @return list<array{titulo:string, parrafos:list<string>}> el primero, con título vacío, es lo que va antes del primer capítulo
     */
    public static function partir(array $lineas): array
    {
        // Las líneas de solo guiones o signos de igual (el separador de algunas ediciones) no son texto.
        $lineas = array_values(array_filter($lineas, static fn (string $linea): bool => preg_match('/^\s*[-=_*]{5,}\s*$/', $linea) !== 1));
        $capitulos = [['titulo' => '', 'parrafos' => []]];
        /** @var list<string> $parrafo */
        $parrafo = [];
        $cerrar = static function () use (&$parrafo, &$capitulos): void {
            if ($parrafo !== []) {
                $capitulos[count($capitulos) - 1]['parrafos'][] = Lineas::unir($parrafo);
                $parrafo = [];
            }
        };
        $n = count($lineas);
        for ($i = 0; $i < $n; $i++) {
            $linea = Lineas::recortar($lineas[$i]);
            if ($linea === '') {
                $cerrar();
                continue;
            }
            $anteriorVacia = $i === 0 || Lineas::recortar($lineas[$i - 1]) === '';
            $esNumero = $anteriorVacia && TextoPlano::esNumeroDeCapitulo($linea);
            // En chino, «第三回» puede venir pegado a la línea de arriba, sin línea en blanco.
            $esHan = preg_match('/\p{Han}/u', $linea) === 1;
            $soloEtiqueta = mb_strlen($linea) <= self::LARGO_ENCABEZADO_HAN;
            $abreCapitulo = Libro::esEncabezadoDeCapitulo($linea);
            if (($abreCapitulo && ($parrafo === [] || ($esHan && $soloEtiqueta))) || ($esNumero && $parrafo === [])) {
                $cerrar();
                // El título sigue en las líneas de abajo, hasta la primera en blanco.
                // En chino y japonés el título suele venir en la misma línea («第一回　甄士隱…»), y lo que
                // sigue es ya el texto: solo se pegan líneas si el encabezado es solo la etiqueta («第一回»).
                $titulo = $linea;
                $yaTieneTitulo = $esHan && !$soloEtiqueta;
                for ($k = 0; !$yaTieneTitulo && $k < self::LINEAS_DE_TITULO && $i + 1 < $n && Lineas::recortar($lineas[$i + 1]) !== ''; $k++) {
                    $titulo .= ' ' . Lineas::recortar($lineas[++$i]);
                }
                $capitulos[] = ['titulo' => $titulo, 'parrafos' => []];
                continue;
            }
            $parrafo[] = $linea;
        }
        $cerrar();
        return $capitulos;
    }
}
