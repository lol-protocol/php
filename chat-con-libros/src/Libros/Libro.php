<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\DetectorDeIdioma;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Normalizador;
use ChatLibros\Texto\Plegado;

/**
 * Un libro en texto plano (o EPUB), dividido en pasajes (párrafos) con el capítulo en que están y con
 * el idioma en que está escrito, o una colección de varios libros (por ejemplo, la obra de un autor)
 * que se consulta como uno solo.
 *
 * Formato que se espera (ver README.md); el archivo puede estar en UTF-8, Windows-1252 o UTF-16
 * (ver Normalizador::aUtf8):
 *   - «Título:» y «Autor:» (o «Title:», «Titre:», «Titel:», «标题：»…, en cualquier idioma con perfil) en
 *     cualquier línea; si faltan, se usan valores genéricos en el idioma del libro.
 *   - «Idioma: fr» (opcional) dice el idioma; si falta, se detecta por el texto.
 *   - «# Capítulo …» (o «# Chapter …», una línea que empiece por «Capítulo», «Chapter», «Kapitel»,
 *     «Глава», «第一章»…) abre un capítulo.
 *   - Los párrafos se separan con una línea en blanco.
 *
 * @phpstan-type Pasaje array{capitulo:string, texto:string}
 */
final class Libro
{
    /** @deprecated desde 2026-11: el valor por defecto sale de mensaje.sin-titulo del perfil del idioma del libro. */
    public const TITULO_POR_DEFECTO = 'Libro sin título';

    /** @deprecated desde 2026-11: el valor por defecto sale de mensaje.sin-autor del perfil del idioma del libro. */
    public const AUTOR_POR_DEFECTO = 'autor desconocido';

    /**
     * @param list<Pasaje> $pasajes
     * @param list<string> $obras los títulos de los libros que reúne, si es una colección (vacío en un libro suelto)
     * @param string $idioma código del perfil de idioma (Idioma::cargar); «und» si no se reconoce
     */
    public function __construct(
        public readonly string $titulo,
        public readonly string $autor,
        public readonly array $pasajes,
        public readonly array $obras = [],
        public readonly string $idioma = 'es',
    ) {
    }

    /**
     * Un libro con su idioma: el que se dice (si hay un perfil de él) o, si no, el que se detecta por el
     * texto; y, donde falte el título o el autor, el valor genérico de ese idioma.
     *
     * @param list<Pasaje> $pasajes
     * @param string $codigoDeclarado el código que dice el libro («es», «fr»…), o vacío
     */
    public static function armar(string $titulo, string $autor, array $pasajes, string $codigoDeclarado = ''): self
    {
        $idioma = Idioma::porCodigo(strtolower($codigoDeclarado));
        if ($idioma === null) {
            $muestra = implode(' ', array_column(array_slice($pasajes, 0, 60), 'texto'));
            $idioma = DetectorDeIdioma::detectar($muestra);
        }
        return new self(
            $titulo !== '' ? $titulo : $idioma->mensaje('sin-titulo'),
            $autor !== '' ? $autor : $idioma->mensaje('sin-autor'),
            $pasajes,
            [],
            $idioma->codigo,
        );
    }

    /**
     * Varios libros como uno: cada pasaje queda con su capítulo precedido por el título del libro
     * («Las horas de Tomás — Capítulo 2: La carta»), de modo que toda cita dice de qué libro viene. El
     * idioma de la colección es el que más libros tienen.
     *
     * @param list<Libro> $libros
     */
    public static function coleccion(string $titulo, array $libros): self
    {
        $pasajes = [];
        $obras = [];
        $autores = [];
        $idiomas = [];
        foreach ($libros as $libro) {
            $obras[] = $libro->titulo;
            $idiomas[$libro->idioma] = ($idiomas[$libro->idioma] ?? 0) + 1;
            if ($libro->autor !== Idioma::cargar($libro->idioma)->mensaje('sin-autor') && !in_array($libro->autor, $autores, true)) {
                $autores[] = $libro->autor;
            }
            foreach ($libro->pasajes as $pasaje) {
                $pasajes[] = ['capitulo' => $libro->titulo . ' — ' . $pasaje['capitulo'], 'texto' => $pasaje['texto']];
            }
        }
        arsort($idiomas);
        $codigo = (string) (array_key_first($idiomas) ?? 'und');
        $perfil = Idioma::cargar($codigo);
        $autor = match (true) {
            $autores === [] => $perfil->mensaje('sin-autor'),
            count($autores) === 1 => $autores[0],
            count($autores) <= 3 => implode(', ', array_slice($autores, 0, -1))
                . ' ' . $perfil->mensaje('y') . ' ' . $autores[count($autores) - 1],
            default => $perfil->mensaje('varios-autores'),
        };
        return new self($titulo, $autor, $pasajes, $obras, $codigo);
    }

    public static function desdeTexto(string $texto): self
    {
        // Quita el BOM de UTF-8 si el archivo lo trae.
        if (str_starts_with($texto, "\xEF\xBB\xBF")) {
            $texto = substr($texto, 3);
        }

        $etiquetas = self::etiquetasDeTodosLosIdiomas();
        $titulo = '';
        $autor = '';
        $codigo = '';
        $pasajes = [];
        $capitulo = 'Inicio';
        $parrafo = [];
        $vistos = [];

        foreach (Lineas::de($texto) as $linea) {
            $l = trim($linea);

            if ($l === '') {
                self::cerrarParrafo($parrafo, $pasajes, $capitulo);
            } elseif (($meta = self::metadato($l, $etiquetas)) !== null) {
                [$clave, $valor] = $meta;
                match ($clave) {
                    'titulo' => $titulo = $valor,
                    'autor' => $autor = $valor,
                    default => $codigo = strtolower($valor),
                };
            } elseif (str_starts_with($l, '#') || self::abreCapitulo($l, $etiquetas)) {
                self::cerrarParrafo($parrafo, $pasajes, $capitulo);
                $capitulo = trim(ltrim($l, '# '));
                // Si cada parte reinicia «Capítulo I», las etiquetas repetidas se numeran para no fundir capítulos.
                $vistos[$capitulo] = ($vistos[$capitulo] ?? 0) + 1;
                if ($vistos[$capitulo] > 1) {
                    $capitulo .= ' · ' . $vistos[$capitulo];
                }
            } else {
                $parrafo[] = $l;
            }
        }
        self::cerrarParrafo($parrafo, $pasajes, $capitulo);

        return self::armar($titulo, $autor, $pasajes, $codigo);
    }

    /**
     * Cierra el párrafo en curso como un pasaje del capítulo vigente, si hay algo.
     *
     * @param list<string> $parrafo
     * @param list<Pasaje> $pasajes
     */
    private static function cerrarParrafo(array &$parrafo, array &$pasajes, string $capitulo): void
    {
        if ($parrafo !== []) {
            $pasajes[] = ['capitulo' => $capitulo, 'texto' => implode(' ', $parrafo)];
            $parrafo = [];
        }
    }

    /** «obra-de_elena» → «Obra de elena»: guiones y guiones bajos a espacios y mayúscula inicial. */
    public static function nombreLegible(string $nombre, string $porDefecto): string
    {
        $nombre = trim(str_replace(['-', '_'], ' ', $nombre));
        return $nombre === '' ? $porDefecto : mb_strtoupper(mb_substr($nombre, 0, 1)) . mb_substr($nombre, 1);
    }

    /** Un .epub se lee con Epub; todo lo demás, como texto plano. */
    public static function desdeArchivo(string $ruta): self
    {
        if (preg_match('/\.epub$/i', $ruta)) {
            return Epub::desdeArchivo($ruta);
        }
        return self::desdeTexto(Normalizador::leer($ruta) ?? throw new \RuntimeException("No se pudo leer el libro: $ruta"));
    }

    /**
     * «Título: X» → ['titulo', 'X']; null si la línea no es un metadato. La etiqueta es lo que
     * hay antes de los dos puntos (de ancho normal o completo), sin importar mayúsculas ni
     * marcas, y puede ser de cualquier idioma con perfil.
     *
     * @param array{titulo:list<string>, autor:list<string>, idioma:list<string>, capitulo:list<string>, regex:list<string>} $etiquetas
     * @return array{string,string}|null
     */
    private static function metadato(string $linea, array $etiquetas): ?array
    {
        if (preg_match('/^([^:：]{1,30}?)\s*[:：]\s*(.*)$/u', $linea, $m) !== 1) {
            return null;
        }
        $etiqueta = Plegado::plegar($m[1]);
        foreach (['titulo', 'autor', 'idioma'] as $clave) {
            if (in_array($etiqueta, $etiquetas[$clave], true)) {
                return [$clave, trim($m[2])];
            }
        }
        return null;
    }

    /** Si una línea abre un capítulo según las palabras de todos los idiomas con perfil («Chapter 3», «Kapitel 3», «第一章»…). */
    public static function esEncabezadoDeCapitulo(string $linea): bool
    {
        return self::abreCapitulo(trim($linea), self::etiquetasDeTodosLosIdiomas());
    }

    /**
     * Si la línea abre un capítulo: empieza con la palabra «capítulo» de algún idioma seguida de
     * un espacio, una cifra o dos puntos, o con una forma como «第一章».
     *
     * @param array{titulo:list<string>, autor:list<string>, idioma:list<string>, capitulo:list<string>, regex:list<string>} $etiquetas
     */
    private static function abreCapitulo(string $linea, array $etiquetas): bool
    {
        $plano = Plegado::plegar($linea);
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
    private static function etiquetasDeTodosLosIdiomas(): array
    {
        static $juntas = null;
        if ($juntas === null) {
            $juntas = ['titulo' => [], 'autor' => [], 'idioma' => [], 'capitulo' => [], 'regex' => []];
            foreach (Idioma::todos() as $idioma) {
                foreach (['titulo', 'autor', 'idioma', 'capitulo'] as $clave) {
                    foreach ($idioma->etiquetas($clave) as $e) {
                        $juntas[$clave][] = Plegado::plegar($e);
                    }
                }
                if ($idioma->capituloRegex() !== null) {
                    $juntas['regex'][] = $idioma->capituloRegex();
                }
            }
            foreach (['titulo', 'autor', 'idioma', 'capitulo'] as $clave) {
                $juntas[$clave] = array_values(array_unique($juntas[$clave]));
            }
        }
        return $juntas;
    }
}
