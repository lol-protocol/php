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
    public static function leer(ZipDeEpub $zip, \DOMXPath $opf, array $manifiesto): array
    {
        $titulos = [];
        foreach ($manifiesto as $item) {
            if ($item['ruta'] !== null && str_contains($item['propiedades'], ' nav ')) {
                $doc = XhtmlAPasajes::htmlADom($zip->entrada($item['ruta']) ?? '');
                $carpeta = ZipDeEpub::carpetaDe($item['ruta']);
                $xpath = new \DOMXPath($doc);
                // Un nav puede traer además la lista de páginas y los «landmarks»: sus enlaces («27») no son títulos.
                $enlaces = $xpath->query("//nav[contains(concat(' ', @*[name()='epub:type'], ' '), ' toc ')]//a[@href]") ?: null;
                if ($enlaces === null || $enlaces->length === 0) {
                    $enlaces = $xpath->query('//nav//a[@href]') ?: [];
                }
                foreach ($enlaces as $a) {
                    /** @var \DOMElement $a */
                    $ruta = ZipDeEpub::resolver($carpeta, $a->getAttribute('href'));
                    $texto = XhtmlAPasajes::limpiar($a->textContent);
                    if ($ruta !== null && $texto !== '' && !isset($titulos[$ruta])) {
                        $titulos[$ruta] = $texto;
                    }
                }
            }
        }
        if ($titulos !== []) {
            return $titulos;
        }

        $idNcx = (string) $opf->evaluate("string(//*[local-name()='spine']/@toc)");
        $ncx = $manifiesto[$idNcx] ?? null;
        $xp = $ncx !== null && $ncx['ruta'] !== null ? $zip->xpathDe($ncx['ruta']) : null;
        if ($ncx !== null && $ncx['ruta'] !== null && $xp !== null) {
            $carpeta = ZipDeEpub::carpetaDe($ncx['ruta']);
            foreach ($xp->query("//*[local-name()='navPoint']") ?: [] as $punto) {
                if (!$punto instanceof \DOMElement) {
                    continue;
                }
                $texto = XhtmlAPasajes::limpiar((string) $xp->evaluate("string(*[local-name()='navLabel']/*[local-name()='text'])", $punto));
                $ruta = ZipDeEpub::resolver($carpeta, (string) $xp->evaluate("string(*[local-name()='content']/@src)", $punto));
                if ($ruta !== null && $texto !== '' && !isset($titulos[$ruta])) {
                    $titulos[$ruta] = $texto;
                }
            }
        }
        return $titulos;
    }
}
