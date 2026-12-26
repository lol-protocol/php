<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Codificacion;
use ChatLibros\Texto\DetectorDeIdioma;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Mayusculas;
use ChatLibros\Texto\Normalizador;

/**
 * Un libro en texto plano (o EPUB), dividido en pasajes (párrafos) con el capítulo en que están y con
 * el idioma en que está escrito, o una colección de varios libros (por ejemplo, la obra de un autor)
 * que se consulta como uno solo.
 *
 * Formato que se espera (ver README.md); el archivo puede estar en UTF-8, UTF-16, Windows-1252 o en las de los libros viejos
 * en ruso, chino y japonés (ver Normalizador::aUtf8):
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
     * texto; y, donde falte el título, el autor o el capítulo de un pasaje, el valor genérico de ese idioma.
     *
     * @param list<Pasaje> $pasajes con el capítulo vacío en los que no tienen
     * @param string $codigoDeclarado el código que dice el libro («es», «en-GB»…), o vacío
     */
    public static function armar(string $titulo, string $autor, array $pasajes, string $codigoDeclarado = ''): self
    {
        $idioma = self::idiomaDe($pasajes, $codigoDeclarado);
        foreach ($pasajes as $i => $pasaje) {
            if ($pasaje['capitulo'] === '') {
                $pasajes[$i]['capitulo'] = $idioma->mensaje('sin-capitulo');
            }
        }
        return new self(
            $titulo !== '' ? $titulo : $idioma->mensaje('sin-titulo'),
            $autor !== '' ? $autor : $idioma->mensaje('sin-autor'),
            $pasajes,
            [],
            $idioma->codigo,
        );
    }

    /** El perfil del idioma del libro. */
    public function perfil(): Idioma
    {
        return Idioma::cargar($this->idioma);
    }

    /**
     * El idioma que declara un libro («es», y también «en-GB» o «pt_BR»), si hay un perfil de él; si no, el que se detecta por sus primeros pasajes.
     *
     * @param list<Pasaje> $pasajes
     */
    public static function idiomaDe(array $pasajes, string $codigoDeclarado): Idioma
    {
        return Idioma::porCodigo(strtolower((string) preg_replace('/[-_].*$/', '', $codigoDeclarado)))
            ?? DetectorDeIdioma::detectar(implode(' ', array_column(array_slice($pasajes, 0, 60), 'texto')));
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
        $vistos = [];
        $autores = [];
        $idiomas = [];
        foreach ($libros as $libro) {
            $obra = self::numerarRepetido($libro->titulo, $vistos); // dos tomos con el mismo título no se funden
            $obras[] = $obra;
            $idiomas[$libro->idioma] = ($idiomas[$libro->idioma] ?? 0) + 1;
            if ($libro->autor !== $libro->perfil()->mensaje('sin-autor') && !in_array($libro->autor, $autores, true)) {
                $autores[] = $libro->autor;
            }
            foreach ($libro->pasajes as $pasaje) {
                $pasajes[] = ['capitulo' => $obra . ' — ' . $pasaje['capitulo'], 'texto' => $pasaje['texto']];
            }
        }
        arsort($idiomas);
        $codigo = (string) (array_key_first($idiomas) ?? Idioma::GENERICO);
        $perfil = Idioma::cargar($codigo);
        $autor = match (true) {
            $autores === [] => $perfil->mensaje('sin-autor'),
            count($autores) <= 3 => $perfil->enumerar($autores),
            default => $perfil->mensaje('varios-autores'),
        };
        return new self($titulo, $autor, $pasajes, $obras, $codigo);
    }

    /**
     * El nombre de un capítulo o de un libro; si ya salió («Capítulo I» en cada parte), con su número de vez, para no fundir dos en uno.
     *
     * @param array<string,int> $vistos cuántas veces salió cada nombre
     */
    public static function numerarRepetido(string $capitulo, array &$vistos): string
    {
        $vistos[$capitulo] = ($vistos[$capitulo] ?? 0) + 1;
        return $vistos[$capitulo] > 1 ? "$capitulo · $vistos[$capitulo]" : $capitulo;
    }

    /** «obra-de_elena» → «Obra de elena»: guiones y guiones bajos a espacios y mayúscula inicial. */
    public static function nombreLegible(string $nombre, string $porDefecto): string
    {
        $nombre = trim(str_replace(['-', '_'], ' ', $nombre));
        return $nombre === '' ? $porDefecto : Mayusculas::inicial($nombre);
    }

    /** @throws \RuntimeException si por sus primeros bytes se ve que el archivo no es texto (un PDF con otra extensión, un Word antiguo…) */
    public static function exigirTexto(string $ruta): void
    {
        $formato = is_file($ruta) ? Codificacion::formatoAjeno((string) @file_get_contents($ruta, false, null, 0, 8)) : null;
        if ($formato !== null) {
            throw new \RuntimeException(basename($ruta) . " no es un libro en texto: es $formato. Guárdalo como texto (.txt), EPUB o Word (.docx); si es un PDF, ponle la extensión .pdf.");
        }
    }

    /** Un .epub se lee con Epub, un .docx con Docx y un .pdf con Pdf; todo lo demás, como texto plano, salvo lo que se ve que no lo es (un RTF…). */
    public static function desdeArchivo(string $ruta): self
    {
        return match (strtolower(pathinfo($ruta, PATHINFO_EXTENSION))) {
            'epub' => Epub::desdeArchivo($ruta),
            'docx' => Docx::desdeArchivo($ruta),
            'pdf' => Pdf::desdeArchivo($ruta),
            default => self::desdeArchivoDeTexto($ruta),
        };
    }

    private static function desdeArchivoDeTexto(string $ruta): self
    {
        self::exigirTexto($ruta);
        return self::desdeTexto(Normalizador::leer($ruta) ?? throw new \RuntimeException("No se pudo leer el libro: $ruta"));
    }

    /** Un texto plano (con «Título:», «Autor:» y capítulos con «#» o «Capítulo N»). Ver TextoPlano. */
    public static function desdeTexto(string $texto): self
    {
        return TextoPlano::leer($texto);
    }

    /** Si una línea abre un capítulo según las palabras de todos los idiomas con perfil. Ver TextoPlano. */
    public static function esEncabezadoDeCapitulo(string $linea): bool
    {
        return TextoPlano::abreCapituloEnCualquierIdioma($linea);
    }
}
