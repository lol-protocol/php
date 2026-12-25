<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Codificacion;

/**
 * El zip de un EPUB o de un Word (.docx), que es una entrada de otra persona: lee por nombre (nunca extrae a disco), con tope por entrada y
 * en total, resuelve las rutas del propio libro sin salirse del zip y lee el XML sin entidades externas ni red.
 */
final class ZipDeEpub
{
    /** Bytes descomprimidos que se aceptan de una sola entrada. */
    public const MAX_ENTRADA = 20 * 1024 * 1024;

    /** Bytes descomprimidos que se leen en total de un libro (los capítulos, no las imágenes). */
    public const MAX_TOTAL = 150 * 1024 * 1024;

    /** Entradas del zip que se aceptan. */
    public const MAX_ENTRADAS = 5000;

    private int $leido = 0;

    /** @param string $formato cómo se llama el libro en los mensajes de error */
    public function __construct(private readonly \ZipArchive $zip, private readonly string $formato = 'EPUB')
    {
    }

    /** Si PHP tiene las extensiones que hacen falta. */
    public static function disponible(): bool
    {
        return class_exists(\ZipArchive::class) && class_exists(\DOMDocument::class);
    }

    /**
     * Abre un libro que es un zip, lo lee con $leer y lo cierra.
     *
     * @param callable(self):Libro $leer
     * @throws \RuntimeException si faltan extensiones, no es un zip o tiene demasiadas entradas
     */
    public static function leerArchivo(string $ruta, string $formato, callable $leer): Libro
    {
        if (!self::disponible()) {
            throw new \RuntimeException("Leer $formato necesita las extensiones zip y dom de PHP.");
        }
        $zip = new \ZipArchive();
        if ($zip->open($ruta, \ZipArchive::RDONLY) !== true) {
            // Word guarda un documento con contraseña, y los .doc de antes de 2007, en el formato antiguo de Office.
            $deOffice = is_file($ruta) && Codificacion::esOfficeAntiguo((string) @file_get_contents($ruta, false, null, 0, 8));
            throw new \RuntimeException($deOffice
                ? basename($ruta) . ' tiene contraseña o es un Word antiguo (.doc): ábrelo en Word y guárdalo como .docx sin contraseña.'
                : "No se pudo abrir el $formato (¿es un archivo válido?): " . basename($ruta));
        }
        try {
            if ($zip->numFiles > self::MAX_ENTRADAS) {
                throw new \RuntimeException("El $formato tiene demasiadas entradas.");
            }
            return $leer(new self($zip, $formato));
        } finally {
            $zip->close();
        }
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
            throw new \RuntimeException("El {$this->formato} descomprimido es demasiado grande.");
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
