<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Idioma;

/**
 * Lee un libro EPUB (2 o 3) y lo convierte en un Libro: título y autor de sus metadatos, los
 * capítulos de su tabla de contenido y un pasaje por cada párrafo (los muy cortos se unen).
 *
 * Es un EPUB, o sea un zip: el archivo es una entrada de otra persona, así que se lee con cuidado.
 *  - No extrae nada a disco: lee entradas por nombre con ZipArchive, y las rutas que trae el propio
 *    EPUB (href de la tabla de contenido y del spine) se resuelven dentro del zip, sin salirse.
 *  - Tope de tamaño por entrada descomprimida, de total leído y de cantidad de entradas.
 *  - El XML se lee sin entidades externas, sin DTD y sin red (LIBXML_NONET, sin LIBXML_NOENT).
 *  - Un EPUB con DRM no se puede leer: se dice, en vez de devolver texto cifrado.
 *
 * Necesita las extensiones zip y dom de PHP. Solo PHP: el port a Java no lee EPUB.
 * Lo que no hace: imágenes, notas al pie enlazadas ni fórmulas (solo el texto), ni PDF.
 *
 * @phpstan-import-type Pasaje from Libro
 */
final class Epub
{
    /** Algoritmos de «encryption.xml» que solo ofuscan las fuentes: no impiden leer el texto. */
    private const OFUSCACION_DE_FUENTES = [
        'http://www.idpf.org/2008/embedding',
        'http://ns.adobe.com/pdf/enc#RC',
    ];

    private function __construct(private readonly ZipDeEpub $zip)
    {
    }

    public static function disponible(): bool
    {
        return class_exists(\ZipArchive::class) && class_exists(\DOMDocument::class);
    }

    /** @throws \RuntimeException si no se puede leer (no es un EPUB, tiene DRM, es enorme…) */
    public static function desdeArchivo(string $ruta): Libro
    {
        if (!self::disponible()) {
            throw new \RuntimeException('Leer EPUB necesita las extensiones zip y dom de PHP.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($ruta, \ZipArchive::RDONLY) !== true) {
            throw new \RuntimeException('No se pudo abrir el EPUB (¿es un archivo .epub válido?): ' . basename($ruta));
        }
        try {
            return (new self(new ZipDeEpub($zip)))->leer(basename($ruta));
        } finally {
            $zip->close();
        }
    }

    private function leer(string $nombreDeArchivo): Libro
    {
        if ($this->zip->cantidad() > ZipDeEpub::MAX_ENTRADAS) {
            throw new \RuntimeException('El EPUB tiene demasiadas entradas.');
        }
        $this->rechazarSiTieneDrm();

        $contenedor = $this->zip->xpathDe('META-INF/container.xml');
        $rutaOpf = $contenedor?->evaluate("string(//*[local-name()='rootfile']/@full-path)");
        if (!is_string($rutaOpf) || $rutaOpf === '') {
            throw new \RuntimeException('El EPUB no tiene META-INF/container.xml con su libro de paquete (.opf).');
        }
        $rutaOpf = ZipDeEpub::resolver('', $rutaOpf) ?? '';
        $opf = $this->zip->xpathDe($rutaOpf);
        if ($opf === null) {
            throw new \RuntimeException('No se pudo leer el paquete .opf del EPUB.');
        }
        $base = ZipDeEpub::carpetaDe($rutaOpf);

        $secciones = $this->secciones($opf, $base);
        $idioma = Libro::idiomaDe(XhtmlAPasajes::unirCortos(array_merge(...$secciones)), self::metadatos($opf, 'language')[0] ?? '');
        return Libro::armar(
            self::metadatos($opf, 'title')[0] ?? Libro::nombreLegible(CarpetaDeLibros::sinExtension($nombreDeArchivo), ''),
            implode(', ', self::metadatos($opf, 'creator')),
            XhtmlAPasajes::unirCortos(self::conCapitulo($secciones, $idioma)),
            $idioma->codigo,
        );
    }

    /** @return list<string> los valores de un metadato (title, creator, language), sin los vacíos ni los repetidos */
    private static function metadatos(\DOMXPath $opf, string $nombre): array
    {
        $valores = [];
        foreach ($opf->query("//*[local-name()='metadata']/*[local-name()='$nombre']") ?: [] as $nodo) {
            $valores[] = TextoDeXhtml::limpiar((string) $nodo->nodeValue);
        }
        return array_values(array_unique(array_filter($valores, static fn (string $v): bool => $v !== '')));
    }

    /** @return array<string,array{ruta:?string, tipo:string, propiedades:string}> los archivos del libro, por su id */
    private static function manifiesto(\DOMXPath $opf, string $base): array
    {
        $manifiesto = [];
        foreach ($opf->query("//*[local-name()='manifest']/*[local-name()='item']") ?: [] as $item) {
            /** @var \DOMElement $item */
            $manifiesto[$item->getAttribute('id')] = [
                'ruta' => ZipDeEpub::resolver($base, $item->getAttribute('href')),
                'tipo' => strtolower($item->getAttribute('media-type')),
                'propiedades' => ' ' . $item->getAttribute('properties') . ' ',
            ];
        }
        return $manifiesto;
    }

    /** @return list<list<Pasaje>> los pasajes de cada archivo del libro, en el orden de lectura */
    private function secciones(\DOMXPath $opf, string $base): array
    {
        $manifiesto = self::manifiesto($opf, $base);
        $titulos = TablaDeContenido::leer($this->zip, $opf, $manifiesto);
        $secciones = [];
        foreach ($opf->query("//*[local-name()='spine']/*[local-name()='itemref']") ?: [] as $ref) {
            /** @var \DOMElement $ref */
            $item = $manifiesto[$ref->getAttribute('idref')] ?? null;
            if ($item === null || $item['ruta'] === null || $ref->getAttribute('linear') === 'no'
                || !in_array($item['tipo'], ['application/xhtml+xml', 'text/html'], true)
                || str_contains($item['propiedades'], ' nav ')) {
                continue;
            }
            $html = $this->zip->entrada($item['ruta']);
            if ($html !== null) {
                $secciones[] = XhtmlAPasajes::pasajes($html, $titulos[$item['ruta']] ?? null);
            }
        }
        return $secciones;
    }

    /**
     * Todos los pasajes, cada uno con su capítulo: «Sección 3» si no tiene, y «I · 2» si el nombre ya salió en otra parte.
     *
     * @param list<list<Pasaje>> $secciones
     * @return list<Pasaje>
     */
    private static function conCapitulo(array $secciones, Idioma $idioma): array
    {
        $pasajes = [];
        $anterior = $etiqueta = '';
        $vistos = [];
        foreach ($secciones as $i => $seccion) {
            foreach ($seccion as $pasaje) {
                $capitulo = $pasaje['capitulo'] !== '' ? $pasaje['capitulo'] : $idioma->mensaje('seccion', ['n' => (string) ($i + 1)]);
                if ($capitulo !== $anterior) {
                    $anterior = $capitulo;
                    $etiqueta = Libro::numerarRepetido($capitulo, $vistos);
                }
                $pasajes[] = ['capitulo' => $etiqueta, 'texto' => $pasaje['texto']];
            }
        }
        return $pasajes;
    }

    /** Resuelve un href dentro del zip (ver ZipDeEpub::resolver). */
    public static function resolver(string $carpeta, string $href): ?string
    {
        return ZipDeEpub::resolver($carpeta, $href);
    }

    /** Topes del zip (ver ZipDeEpub). */
    public const MAX_ENTRADA = ZipDeEpub::MAX_ENTRADA;

    private function rechazarSiTieneDrm(): void
    {
        $xml = $this->zip->entrada('META-INF/encryption.xml');
        if ($xml === null) {
            return;
        }
        $xp = $this->zip->xpath($xml);
        foreach ($xp?->query('//@Algorithm') ?: [] as $algoritmo) {
            if (!in_array($algoritmo->nodeValue, self::OFUSCACION_DE_FUENTES, true)) {
                throw new \RuntimeException('El EPUB tiene DRM (está cifrado): no se puede leer su texto.');
            }
        }
    }
}
