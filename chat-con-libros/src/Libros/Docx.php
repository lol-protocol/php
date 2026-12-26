<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

/**
 * Lee un libro en Word (.docx): los capítulos son sus párrafos con estilo «Título 1» a «Título 3» y, como en un .txt, los que
 * empiezan por «Capítulo N»; cada párrafo es un pasaje. El título y el autor son los que diga el texto («Título: …»); si no, el
 * párrafo con estilo «Título» y las propiedades del documento.
 *
 * Un .docx es un zip de otra persona: se abre con los mismos cuidados que un EPUB (ver ZipDeLibro). Solo PHP, y necesita zip y dom.
 * Lo que no lee: imágenes, notas al pie, encabezados y pies de página, comentarios, lo borrado con control de cambios ni el índice.
 */
final class Docx
{
    /** Elementos cuyo texto no es del libro: lo borrado o movido con control de cambios, y la copia de un cuadro de texto para Word viejos. */
    private const OMITIR = ['del', 'moveFrom', 'Fallback'];

    private function __construct(private readonly ZipDeLibro $zip)
    {
    }

    /** @throws \RuntimeException si no se puede leer (no es un .docx, tiene contraseña, es enorme…) */
    public static function desdeArchivo(string $ruta): Libro
    {
        return ZipDeLibro::leerArchivo($ruta, 'Word', static fn (ZipDeLibro $zip): Libro => (new self($zip))->leer(basename($ruta)));
    }

    private function leer(string $nombreDeArchivo): Libro
    {
        $relaciones = $this->zip->xpathDe('_rels/.rels');
        $principal = $relaciones?->evaluate("string(//*[local-name()='Relationship'][contains(@Type, '/relationships/officeDocument')]/@Target)");
        $rutaDelTexto = ZipDeLibro::resolver('', is_string($principal) && $principal !== '' ? $principal : 'word/document.xml') ?? '';
        $cuerpo = ($this->zip->xpathDe($rutaDelTexto)?->query("/*[local-name()='document']/*[local-name()='body']") ?: null)?->item(0);
        if (!$cuerpo instanceof \DOMElement) {
            throw new \RuntimeException("No encontré el texto dentro del Word (¿es un .docx válido?): $nombreDeArchivo");
        }
        $estilos = new EstilosDeDocx($this->zip->xpathDe((string) ZipDeLibro::resolver(ZipDeLibro::carpetaDe($rutaDelTexto), 'styles.xml')));
        $parrafos = [];
        self::recorrer($cuerpo, $estilos, $parrafos);
        return TextoPlano::leer(DocumentoATexto::armar($parrafos, $this->propiedad('title'), $this->propiedad('creator'), $nombreDeArchivo));
    }

    /** Una propiedad del documento («title», «creator»), o vacío. */
    private function propiedad(string $nombre): string
    {
        $valor = $this->zip->xpathDe('docProps/core.xml')?->evaluate("string(//*[local-name()='$nombre'])");
        return is_string($valor) ? TextoDeXhtml::limpiar($valor) : '';
    }

    /**
     * Los párrafos con texto de un elemento, en orden, también los de tablas y cuadros de texto, sin las líneas del índice.
     *
     * @param list<array{clase:string, texto:string}> $parrafos
     */
    private static function recorrer(\DOMElement $nodo, EstilosDeDocx $estilos, array &$parrafos): void
    {
        foreach (self::hijos($nodo) as $hijo) {
            if ($hijo->localName === 'p') {
                // Un salto dentro del párrafo separa líneas: «Título: …» y «Autor: …» pueden venir en uno solo.
                $texto = trim(implode("\n", array_filter(array_map(TextoDeXhtml::limpiar(...), explode("\n", self::texto($hijo))), static fn (string $l): bool => $l !== '')));
                $clase = $estilos->clase($hijo);
                if ($texto !== '' && $clase !== EstilosDeDocx::INDICE) {
                    $parrafos[] = ['clase' => $clase, 'texto' => $texto];
                }
            }
            self::recorrer($hijo, $estilos, $parrafos);
        }
    }

    /** El texto propio de un párrafo, sin el de los párrafos de un cuadro de texto que lleve dentro. */
    private static function texto(\DOMElement $nodo): string
    {
        $texto = '';
        foreach (self::hijos($nodo) as $hijo) {
            $texto .= match ($hijo->localName) {
                't' => $hijo->textContent,
                'tab' => ' ',
                'br', 'cr' => "\n",
                'noBreakHyphen' => '-',
                'p', 'pPr', 'rPr', 'rt' => '', // rt: la lectura de un ideograma (furigana)
                default => self::texto($hijo),
            };
        }
        return $texto;
    }

    /** @return iterable<\DOMElement> los elementos que hay dentro de otro, menos los que no son texto del libro */
    private static function hijos(\DOMElement $nodo): iterable
    {
        foreach ($nodo->childNodes as $hijo) {
            if ($hijo instanceof \DOMElement && !in_array($hijo->localName, self::OMITIR, true)) {
                yield $hijo;
            }
        }
    }
}
