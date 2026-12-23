<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

/**
 * El zip de un EPUB, que es una entrada de otra persona: lee por nombre (nunca extrae a disco), con tope por entrada y
 * en total, resuelve las rutas del propio EPUB sin salirse del zip y lee el XML sin entidades externas ni red.
 */
final class ZipDeEpub
{
    /** Bytes descomprimidos que se aceptan de una sola entrada. */
    public const MAX_ENTRADA = 20 * 1024 * 1024;

    /** Bytes descomprimidos que se leen en total de un EPUB (los capítulos, no las imágenes). */
    public const MAX_TOTAL = 150 * 1024 * 1024;

    /** Entradas del zip que se aceptan. */
    public const MAX_ENTRADAS = 5000;

    private int $leido = 0;

    public function __construct(private readonly \ZipArchive $zip)
    {
    }

    /** Cuántas entradas trae el zip. */
    public function cantidad(): int
    {
        return $this->zip->numFiles;
    }

    /** Lee una entrada del zip por su nombre, con tope de tamaño; null si no existe o es enorme. */
    public function entrada(string $nombre): ?string
    {
        if ($nombre === '') {
            return null;
        }
        $datos = $this->zip->getFromName($nombre, self::MAX_ENTRADA + 1);
        if ($datos === false || strlen($datos) > self::MAX_ENTRADA) {
            return null;
        }
        $this->leido += strlen($datos);
        if ($this->leido > self::MAX_TOTAL) {
            throw new \RuntimeException('El EPUB descomprimido es demasiado grande.');
        }
        return $datos;
    }

    /**
     * Resuelve un href relativo a una carpeta del zip, sin salirse de él: «../x» desde la raíz es
     * null. Quita el #fragmento y decodifica %20.
     */
    public static function resolver(string $carpeta, string $href): ?string
    {
        $href = rawurldecode(explode('#', $href, 2)[0]);
        if ($href === '' || preg_match('#^[a-z][a-z0-9+.-]*:#i', $href) || str_contains($href, "\0")) {
            return null;
        }
        $partes = [];
        foreach (explode('/', ($href[0] === '/' ? '' : $carpeta . '/') . $href) as $parte) {
            if ($parte === '' || $parte === '.') {
                continue;
            }
            if ($parte === '..') {
                if ($partes === []) {
                    return null;
                }
                array_pop($partes);
                continue;
            }
            $partes[] = $parte;
        }
        return $partes === [] ? null : implode('/', $partes);
    }

    /** El XML de una entrada del zip, listo para consultar con XPath; null si falta o no es XML. */
    public function xpathDe(string $nombre): ?\DOMXPath
    {
        return $this->xpath($this->entrada($nombre) ?? '');
    }

    /** La carpeta de una ruta del zip, o «» si está en la raíz. */
    public static function carpetaDe(string $ruta): string
    {
        $carpeta = dirname($ruta);
        return $carpeta === '.' ? '' : $carpeta;
    }

    public function xpath(string $xml): ?\DOMXPath
    {
        if (trim($xml) === '') {
            return null;
        }
        $doc = new \DOMDocument();
        $ok = self::sinAvisosDeXml(static fn (): bool => $doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
        return $ok ? new \DOMXPath($doc) : null;
    }

    /**
     * Lee XML o HTML mal formado sin que libxml avise por pantalla, y deja su ajuste como estaba.
     *
     * @param callable():bool $leer
     */
    public static function sinAvisosDeXml(callable $leer): bool
    {
        $anterior = libxml_use_internal_errors(true);
        $ok = $leer();
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);
        return $ok;
    }
}
