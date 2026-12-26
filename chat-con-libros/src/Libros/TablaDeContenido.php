<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

/** Los títulos de los capítulos de un EPUB, de su tabla de contenido (EPUB 3 o EPUB 2). */
final class TablaDeContenido
{
    /**
     * El título de cada archivo según la tabla de contenido: la de EPUB 3 («nav») o, si no hay, la
     * NCX de EPUB 2. Solo se guarda el primer título de cada archivo.
     *
     * @param array<string,array{ruta:?string, tipo:string, propiedades:string}> $manifiesto
     * @return array<string,string> ruta del archivo dentro del zip → título
     */
    public static function leer(ZipDeLibro $zip, \DOMXPath $opf, array $manifiesto): array
    {
        $titulos = [];
        foreach ($manifiesto as $item) {
            if ($item['ruta'] !== null && str_contains($item['propiedades'], ' nav ')) {
                $doc = TextoDeXhtml::documento($zip->entrada($item['ruta']) ?? '');
                $carpeta = ZipDeLibro::carpetaDe($item['ruta']);
                $xpath = new \DOMXPath($doc);
                // Un nav puede traer además la lista de páginas y los «landmarks»: sus enlaces («27») no son títulos.
                $enlaces = $xpath->query("//nav[contains(concat(' ', @*[name()='epub:type'], ' '), ' toc ')]//a[@href]") ?: null;
                if ($enlaces === null || $enlaces->length === 0) {
                    $enlaces = $xpath->query('//nav//a[@href]') ?: [];
                }
                foreach ($enlaces as $enlace) {
                    /** @var \DOMElement $enlace */
                    self::anotar($titulos, $carpeta, $enlace->getAttribute('href'), TextoDeXhtml::de($enlace));
                }
            }
        }
        if ($titulos !== []) {
            return $titulos;
        }

        $idNcx = (string) $opf->evaluate("string(//*[local-name()='spine']/@toc)");
        // Hay libros que no dicen en el spine cuál es su NCX: se busca por su tipo.
        $porTipo = array_filter($manifiesto, static fn (array $item): bool => $item['tipo'] === 'application/x-dtbncx+xml');
        $ncx = $manifiesto[$idNcx] ?? (array_values($porTipo)[0] ?? null);
        $xpathDelNcx = $ncx !== null && $ncx['ruta'] !== null ? $zip->xpathDe($ncx['ruta']) : null;
        if ($ncx !== null && $ncx['ruta'] !== null && $xpathDelNcx !== null) {
            $carpeta = ZipDeLibro::carpetaDe($ncx['ruta']);
            foreach ($xpathDelNcx->query("//*[local-name()='navPoint']") ?: [] as $punto) {
                if (!$punto instanceof \DOMElement) {
                    continue;
                }
                self::anotar(
                    $titulos,
                    $carpeta,
                    (string) $xpathDelNcx->evaluate("string(*[local-name()='content']/@src)", $punto),
                    (string) $xpathDelNcx->evaluate("string(*[local-name()='navLabel']/*[local-name()='text'])", $punto),
                );
            }
        }
        return $titulos;
    }

    /**
     * Anota el título de un archivo, si el enlace lleva a uno del libro, tiene texto y es el primero de ese archivo.
     *
     * @param array<string,string> $titulos
     */
    private static function anotar(array &$titulos, string $carpeta, string $enlace, string $texto): void
    {
        $ruta = ZipDeLibro::resolver($carpeta, $enlace);
        $titulo = TextoDeXhtml::limpiar($texto);
        if ($ruta !== null && $titulo !== '') {
            $titulos[$ruta] ??= $titulo;
        }
    }
}
