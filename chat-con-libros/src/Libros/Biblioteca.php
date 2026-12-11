<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Busqueda\CacheDeTerminos;
use ChatLibros\Chat\Conversador;
use ChatLibros\Estilo\Modernizador;
use ChatLibros\Rutas;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Normalizador;
use ChatLibros\Texto\Sinonimos;

/**
 * Los libros que se pueden elegir: los .txt y .epub de datos/estaticos/ejemplos/ y datos/dinamicos/mis-libros/, y cada subcarpeta
 * de ellas que tenga libros, que se consulta como una colección (la obra de un autor, una saga…).
 *
 * El id de un libro es su ruta relativa a la raíz del proyecto («datos/estaticos/ejemplos/muestra.txt»,
 * «datos/dinamicos/mis-libros/Elena Varela»). La web solo acepta ids de esta lista, nunca una ruta del cliente.
 *
 * Sinónimos: los de su idioma (datos/estaticos/sinonimos/<código>.tsv) más, si existen, los del libro
 * («<libro>.sinonimos.tsv» junto al archivo) o los de la colección («sinonimos.tsv» dentro de su carpeta).
 */
final class Biblioteca
{
    public const EXTENSIONES = ['txt', 'epub'];

    /** @param list<string> $carpetas subcarpetas de la raíz donde se buscan libros */
    public function __construct(
        private readonly string $raiz,
        private readonly array $carpetas = Rutas::CARPETAS_DE_LIBROS,
    ) {
    }

    /**
     * Archivos sueltos y colecciones, por carpeta y en orden alfabético (primero los archivos).
     *
     * @return list<string>
     */
    public function ids(): array
    {
        $ids = [];
        foreach ($this->carpetas as $carpeta) {
            $archivos = $colecciones = [];
            foreach (self::entradasDe($this->ruta($carpeta)) as $entrada) {
                $ruta = $this->ruta($carpeta . '/' . $entrada);
                if (is_file($ruta) && self::esLibro($entrada)) {
                    $archivos[] = $carpeta . '/' . $entrada;
                } elseif (is_dir($ruta) && self::librosDe($ruta) !== []) {
                    $colecciones[] = $carpeta . '/' . $entrada;
                }
            }
            array_push($ids, ...$archivos, ...$colecciones);
        }
        return $ids;
    }

    public function cargar(string $id): Libro
    {
        return self::cargarRuta($this->ruta($id));
    }

    private function ruta(string $id): string
    {
        return $this->raiz . '/' . $id;
    }

    public function modernizador(string $id): ?Modernizador
    {
        return self::modernizadorDeRuta($this->ruta($id));
    }

    /**
     * El conversador de un libro o colección de la lista (ver conversadorDeRuta). Como la web arranca un proceso por pedido,
     * guarda en disco lo que cuesta armar en un libro largo (ver CacheDeTerminos).
     */
    public function conversador(string $id): Conversador
    {
        return self::conversadorDeRuta($this->raiz, $this->ruta($id), CacheDeTerminos::paraRaiz($this->raiz));
    }

    public function sinonimos(string $id, Libro $libro): Sinonimos
    {
        return self::sinonimosDeRuta($this->raiz, $this->ruta($id), $libro);
    }

    /**
     * Un archivo (.txt o .epub) o una carpeta con libros, que se junta en una colección. Un libro de
     * la carpeta sin texto se salta; si no queda ninguno, el resultado trae cero pasajes.
     */
    public static function cargarRuta(string $ruta): Libro
    {
        if (!is_dir($ruta)) {
            return Libro::desdeArchivo($ruta);
        }
        $libros = [];
        foreach (self::librosDe($ruta) as $archivo) {
            $libro = Libro::desdeArchivo($archivo);
            if ($libro->pasajes !== []) {
                $libros[] = $libro;
            }
        }
        return Libro::coleccion(Libro::nombreLegible(basename(rtrim($ruta, '/')), 'Colección'), $libros);
    }

    /** Los sinónimos del idioma del libro (de $raiz/datos/estaticos/sinonimos/) y los del libro o de la colección en $ruta. */
    public static function sinonimosDeRuta(string $raiz, string $ruta, Libro $libro): Sinonimos
    {
        return Sinonimos::desdeArchivos([
            "$raiz/datos/estaticos/sinonimos/{$libro->idioma}.tsv",
            self::junto($ruta, 'sinonimos.tsv'),
        ], Idioma::cargar($libro->idioma));
    }

    /**
     * El conversador de un .txt, un .epub o una carpeta de libros: con su libro, sus sinónimos (los del idioma y los
     * suyos) y su tabla de modernización, si la tiene. Es lo que armaban a mano la terminal, la web, los scripts de
     * bin/ y las pruebas.
     */
    public static function conversadorDeRuta(string $raiz, string $ruta, ?CacheDeTerminos $cache = null): Conversador
    {
        $libro = self::cargarRuta($ruta);
        return new Conversador($libro, self::sinonimosDeRuta($raiz, $ruta, $libro), null, self::modernizadorDeRuta($ruta), null, $cache);
    }

    /** La tabla de modernización del libro o de la colección en $ruta (<libro>.modernizar.json), si la tiene. */
    public static function modernizadorDeRuta(string $ruta): ?Modernizador
    {
        return Modernizador::paraRuta($ruta);
    }

    /**
     * Donde se guarda un archivo de datos de un libro o de una colección: «<libro>.<nombre>» junto al libro (sin su
     * extensión) o «<nombre>» dentro de la carpeta de la colección. No comprueba que exista.
     */
    public static function junto(string $ruta, string $nombre): string
    {
        return is_dir($ruta)
            ? rtrim($ruta, '/') . '/' . $nombre
            : (string) preg_replace('/\.(txt|epub)$/i', '', $ruta) . '.' . $nombre;
    }

    /** @return list<string> las rutas de los libros de una carpeta, en orden alfabético */
    public static function librosDe(string $carpeta): array
    {
        $libros = [];
        foreach (self::entradasDe($carpeta) as $entrada) {
            if (self::esLibro($entrada) && is_file($carpeta . '/' . $entrada)) {
                $libros[] = rtrim($carpeta, '/') . '/' . $entrada;
            }
        }
        return $libros;
    }

    /**
     * Los nombres de una carpeta sin los ocultos, en orden alfabético; vacío si la carpeta no existe (p. ej.
     * datos/dinamicos/mis-libros/, que no existe hasta que pones algo ahí).
     *
     * @return list<string>
     */
    private static function entradasDe(string $carpeta): array
    {
        if (!is_dir($carpeta)) {
            return [];
        }
        return array_values(array_filter(
            self::ordenar(scandir($carpeta) ?: []),
            static fn (string $nombre): bool => $nombre !== '' && $nombre[0] !== '.',
        ));
    }

    /**
     * Orden alfabético de verdad: sin distinguir mayúsculas ni acentos y con los números por su
     * valor («libro 2» antes que «libro 10»). Con sort() salía «Mango, Zorro, apple, banana, Árbol».
     *
     * @param list<string> $nombres
     * @return list<string>
     */
    private static function ordenar(array $nombres): array
    {
        usort($nombres, static fn (string $a, string $b): int => strnatcmp(Normalizador::texto($a), Normalizador::texto($b)) ?: strcmp($a, $b));
        return $nombres;
    }

    private static function esLibro(string $nombre): bool
    {
        return in_array(strtolower(pathinfo($nombre, PATHINFO_EXTENSION)), self::EXTENSIONES, true);
    }
}
