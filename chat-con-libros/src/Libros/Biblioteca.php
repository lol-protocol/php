<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Busqueda\CacheDeTerminos;
use ChatLibros\Chat\Conversador;
use ChatLibros\Estilo\Modernizador;
use ChatLibros\Rutas;
use ChatLibros\Texto\Sinonimos;

/**
 * Los libros que se pueden elegir: los .txt, .epub, .docx y .pdf de datos/estaticos/ejemplos/ y datos/dinamicos/mis-libros/, y cada subcarpeta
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
            foreach (CarpetaDeLibros::entradasDe($this->ruta($carpeta)) as $entrada) {
                $ruta = $this->ruta($carpeta . '/' . $entrada);
                if (is_file($ruta) && CarpetaDeLibros::esLibro($entrada)) {
                    $archivos[] = $carpeta . '/' . $entrada;
                } elseif (is_dir($ruta) && CarpetaDeLibros::librosDe($ruta) !== []) {
                    $colecciones[] = $carpeta . '/' . $entrada;
                }
            }
            array_push($ids, ...$archivos, ...$colecciones);
        }
        return $ids;
    }

    /** @param (callable(string): void)|null $alSaltar ver cargarRuta */
    public function cargar(string $id, ?callable $alSaltar = null): Libro
    {
        return self::cargarRuta($this->ruta($id), $alSaltar);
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
     * Un archivo (.txt, .epub, .docx o .pdf) o una carpeta con libros, que se junta en una colección. Un libro de
     * la carpeta sin texto se salta, y se avisa; si no queda ninguno, el resultado trae cero pasajes. Uno que no se puede leer
     * también se salta, para no perder los demás.
     *
     * @param (callable(string): void)|null $alSaltar recibe el motivo de cada libro de la carpeta que queda fuera
     * @throws \RuntimeException si no se puede leer el libro o ninguno de los de la carpeta
     */
    public static function cargarRuta(string $ruta, ?callable $alSaltar = null): Libro
    {
        if (!is_dir($ruta)) {
            return Libro::desdeArchivo($ruta);
        }
        $libros = $errores = $motivos = [];
        foreach (CarpetaDeLibros::librosDe($ruta) as $archivo) {
            try {
                $libro = Libro::desdeArchivo($archivo);
            } catch (\RuntimeException $e) {
                $errores[] = $e;
                $motivos[] = $e->getMessage();
                continue;
            }
            if ($libro->pasajes !== []) {
                $libros[] = $libro;
            } else {
                $motivos[] = basename($archivo) . ' no tiene texto que leer.';
            }
        }
        if ($libros === [] && $errores !== []) {
            throw $errores[0];
        }
        foreach ($alSaltar === null ? [] : $motivos as $motivo) {
            $alSaltar($motivo);
        }
        // Con «.» o «..», el nombre de la carpeta de verdad.
        $nombre = basename(preg_match('#(?:^|/)\.{1,2}/*$#', $ruta) === 1 ? (realpath($ruta) ?: '') : $ruta);
        return Libro::coleccion(Libro::nombreLegible($nombre, 'Colección'), $libros);
    }

    /** Los sinónimos del idioma del libro (de $raiz/datos/estaticos/sinonimos/) y los del libro o de la colección en $ruta. */
    public static function sinonimosDeRuta(string $raiz, string $ruta, Libro $libro): Sinonimos
    {
        return Sinonimos::desdeArchivos([
            "$raiz/datos/estaticos/sinonimos/{$libro->idioma}.tsv",
            CarpetaDeLibros::junto($ruta, 'sinonimos.tsv'),
        ], $libro->perfil());
    }

    /**
     * El conversador de un .txt, un .epub, un .docx, un .pdf o una carpeta de libros: con su libro, sus sinónimos (los del idioma y los
     * suyos) y su tabla de modernización, si la tiene. Es lo que armaban a mano la terminal, la web, los scripts de
     * bin/ y las pruebas.
     *
     * @param (callable(string): void)|null $alSaltar ver cargarRuta
     */
    public static function conversadorDeRuta(string $raiz, string $ruta, ?CacheDeTerminos $cache = null, ?callable $alSaltar = null): Conversador
    {
        $libro = self::cargarRuta($ruta, $alSaltar);
        return new Conversador($libro, self::sinonimosDeRuta($raiz, $ruta, $libro), null, self::modernizadorDeRuta($ruta), null, $cache);
    }

    /** La tabla de modernización del libro o de la colección en $ruta (<libro>.modernizar.json), si la tiene. */
    public static function modernizadorDeRuta(string $ruta): ?Modernizador
    {
        return Modernizador::paraRuta($ruta);
    }
}
