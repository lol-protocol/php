<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Normalizador;

/**
 * Lo que se sabe de una carpeta de libros sin abrir ninguno: cuáles son (.txt, .epub, .docx y .pdf, en orden alfabético de verdad,
 * sin ocultos) y dónde van los archivos de datos de un libro o de una colección.
 */
final class CarpetaDeLibros
{
    public const EXTENSIONES = ['txt', 'epub', 'docx', 'pdf'];

    /**
     * Donde se guarda un archivo de datos de un libro o de una colección: «<libro>.<nombre>» junto al libro (sin su
     * extensión) o «<nombre>» dentro de la carpeta de la colección. No comprueba que exista.
     */
    public static function junto(string $ruta, string $nombre): string
    {
        return is_dir($ruta)
            ? rtrim($ruta, '/') . '/' . $nombre
            : self::sinExtension($ruta) . '.' . $nombre;
    }

    /** La ruta o el nombre de un libro sin su .txt, .epub, .docx o .pdf; cualquier otra extensión se queda. */
    public static function sinExtension(string $ruta): string
    {
        return (string) preg_replace('/\.(' . implode('|', self::EXTENSIONES) . ')$/i', '', $ruta);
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
     * Los nombres de una carpeta sin los ocultos ni los «~$libro.docx» que Word deja mientras un documento está abierto, en orden alfabético; vacío si la carpeta no existe (p. ej.
     * datos/dinamicos/mis-libros/, que no existe hasta que pones algo ahí).
     *
     * @return list<string>
     */
    public static function entradasDe(string $carpeta): array
    {
        if (!is_dir($carpeta)) {
            return [];
        }
        return array_values(array_filter(
            self::ordenar(scandir($carpeta) ?: []),
            static fn (string $nombre): bool => $nombre !== '' && $nombre[0] !== '.' && !str_starts_with($nombre, '~$'),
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

    public static function esLibro(string $nombre): bool
    {
        return in_array(strtolower(pathinfo($nombre, PATHINFO_EXTENSION)), self::EXTENSIONES, true);
    }
}
