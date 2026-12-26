<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Plegado;

/** Las palabras con que un libro en texto plano dice su título, su autor, su idioma y sus capítulos, en cualquier idioma con perfil. */
final class EtiquetasDeLibro
{
    /** Cuántas letras del comienzo de una línea se miran para saber si abre un capítulo (la palabra más larga tiene 8). */
    public const LETRAS_DE_ENCABEZADO = 60;

    /** Hasta cuántas letras una línea es un encabezado sin mirar más, y hasta cuántas puede serlo (los del Quijote pasan de 200). */
    private const LARGO_NORMAL = 120;
    private const LARGO_MAXIMO = 400;

    /** Un encabezado largo separa su número del título («Capítulo XX. De la jamás vista…»); «Capítulo 3 de la ley dice que…» es un párrafo. */
    private const NUMERO_Y_TITULO = '/^\S+ +\S*[.:,：，] /u';

    /**
     * «Título: X» → ['titulo', 'X']; null si la línea no es un metadato. La etiqueta es lo que
     * hay antes de los dos puntos (de ancho normal o completo), sin importar mayúsculas ni
     * marcas, y puede ser de cualquier idioma con perfil.
     *
     * @return array{string,string}|null
     */
    public static function metadato(string $linea): ?array
    {
        if (preg_match('/^([^:：]{1,30}?)\s*[:：]\s*(.*)$/u', $linea, $m) !== 1) {
            return null;
        }
        $etiqueta = Plegado::plegar($m[1]);
        foreach (['titulo', 'autor', 'idioma'] as $clave) {
            if (in_array($etiqueta, self::deTodosLosIdiomas()[$clave], true)) {
                return [$clave, Lineas::recortar($m[2])];
            }
        }
        return null;
    }

    /**
     * Si la línea abre un capítulo: empieza con la palabra «capítulo» de algún idioma seguida de
     * un espacio, una cifra o dos puntos, o con una forma como «第一章».
     *
     * @param bool $enParrafo si viene pegada debajo de otra: «…como vimos en el» / «capítulo anterior, la casa…» es una oración cortada
     */
    public static function abreCapitulo(string $linea, bool $enParrafo = false): bool
    {
        $largo = mb_strlen($linea);
        if ($largo > self::LARGO_MAXIMO || ($largo > self::LARGO_NORMAL && preg_match(self::NUMERO_Y_TITULO, $linea) !== 1)
            || ($enParrafo && preg_match('/^\p{Ll}/u', $linea) === 1)) {
            return false;
        }
        $etiquetas = self::deTodosLosIdiomas();
        // Solo importa el comienzo: plegar un párrafo entero para mirar sus primeras letras era lo más caro de leer un libro.
        $plano = Plegado::plegar(mb_substr($linea, 0, self::LETRAS_DE_ENCABEZADO));
        foreach ($etiquetas['capitulo'] as $palabra) {
            if (str_starts_with($plano, $palabra)) {
                $siguiente = mb_substr($plano, mb_strlen($palabra), 1);
                if ($siguiente === '' || preg_match('/^[\s\d:：]$/u', $siguiente) === 1) {
                    return true;
                }
            }
        }
        foreach ($etiquetas['regex'] as $regex) {
            if (preg_match('/' . str_replace('/', '\/', $regex) . '/u', $linea) === 1) {
                return true;
            }
        }
        return false;
    }

    /**
     * Las etiquetas de todos los perfiles juntas: un libro puede decir «Title:» sin decir de qué
     * idioma es, y el idioma se detecta después, con el texto.
     *
     * @return array{titulo:list<string>, autor:list<string>, idioma:list<string>, capitulo:list<string>, regex:list<string>}
     */
    private static function deTodosLosIdiomas(): array
    {
        static $juntas = null;
        if ($juntas === null) {
            $juntas = ['regex' => []];
            foreach (['titulo', 'autor', 'idioma', 'capitulo'] as $clave) {
                $deCadaIdioma = array_map(static fn (Idioma $i): array => $i->etiquetas($clave), Idioma::todos());
                $juntas[$clave] = array_values(array_unique(array_map(Plegado::plegar(...), array_merge(...$deCadaIdioma))));
            }
            foreach (Idioma::todos() as $idioma) {
                if ($idioma->capituloRegex() !== null) {
                    $juntas['regex'][] = $idioma->capituloRegex();
                }
            }
        }
        return $juntas;
    }
}
