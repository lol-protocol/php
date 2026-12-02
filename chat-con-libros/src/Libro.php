<?php
declare(strict_types=1);

namespace ChatLibros;

/**
 * Un libro en texto plano, dividido en pasajes (párrafos) con el capítulo en que están, y con
 * el idioma en que está escrito.
 *
 * Formato que se espera (ver README.md):
 *   - «Título:» y «Autor:» (o «Title:», «Titre:», «Titel:», «标题：»…, en cualquier idioma con perfil) en
 *     cualquier línea; si faltan, se usan valores genéricos en el idioma del libro.
 *   - «Idioma: fr» (opcional) dice el idioma; si falta, se detecta por el texto.
 *   - «# Capítulo …» (o «# Chapter …», una línea que empiece por «Capítulo», «Chapter», «Kapitel»,
 *     «Глава», «第一章»…) abre un capítulo.
 *   - Los párrafos se separan con una línea en blanco.
 */
final class Libro
{
    /** @deprecated desde 2026-11: el valor por defecto sale de mensaje.sin-titulo del perfil del idioma del libro. */
    public const TITULO_POR_DEFECTO = 'Libro sin título';

    /** @deprecated desde 2026-11: el valor por defecto sale de mensaje.sin-autor del perfil del idioma del libro. */
    public const AUTOR_POR_DEFECTO = 'autor desconocido';

    /**
     * @param list<array{capitulo:string, texto:string}> $pasajes
     * @param string $idioma código del perfil de idioma (Idioma::cargar); «und» si no se reconoce
     */
    public function __construct(
        public readonly string $titulo,
        public readonly string $autor,
        public readonly array $pasajes,
        public readonly string $idioma = 'es',
    ) {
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

        // Por referencia: el párrafo se cierra con el capítulo vigente en ese momento.
        $cerrarParrafo = static function () use (&$parrafo, &$pasajes, &$capitulo): void {
            if ($parrafo !== []) {
                $pasajes[] = ['capitulo' => $capitulo, 'texto' => implode(' ', $parrafo)];
                $parrafo = [];
            }
        };

        foreach (preg_split('/\r\n|\n|\r/', $texto) ?: [] as $linea) {
            $l = trim($linea);

            if ($l === '') {
                $cerrarParrafo();
            } elseif (($meta = self::metadato($l, $etiquetas)) !== null) {
                [$clave, $valor] = $meta;
                match ($clave) {
                    'titulo' => $titulo = $valor,
                    'autor' => $autor = $valor,
                    default => $codigo = strtolower($valor),
                };
            } elseif (str_starts_with($l, '#') || self::abreCapitulo($l, $etiquetas)) {
                $cerrarParrafo();
                $capitulo = trim(ltrim($l, '# '));
            } else {
                $parrafo[] = $l;
            }
        }
        $cerrarParrafo();

        // El idioma que dice el libro, si hay un perfil de él; si no, el que se detecta por el texto.
        $idioma = Idioma::porCodigo($codigo);
        if ($idioma === null) {
            $muestra = implode(' ', array_column(array_slice($pasajes, 0, 60), 'texto'));
            $idioma = Idioma::detectar($muestra);
        }

        return new self(
            $titulo !== '' ? $titulo : $idioma->mensaje('sin-titulo'),
            $autor !== '' ? $autor : $idioma->mensaje('sin-autor'),
            $pasajes,
            $idioma->codigo,
        );
    }

    public static function desdeArchivo(string $ruta): self
    {
        $texto = file_get_contents($ruta);
        if ($texto === false) {
            throw new \RuntimeException("No se pudo leer el libro: $ruta");
        }
        return self::desdeTexto($texto);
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

    /**
     * Si la línea abre un capítulo: empieza con la palabra «capítulo» de algún idioma seguida de
     * un espacio, una cifra, dos puntos o un punto, o con una forma como «第一章».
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
