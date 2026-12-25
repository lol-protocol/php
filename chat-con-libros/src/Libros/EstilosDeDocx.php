<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

/**
 * Qué es cada párrafo de un Word según su estilo: el título del libro, un capítulo, una línea del índice o texto. Word guarda el
 * nombre de sus estilos en inglés («heading 1») aunque el programa esté en otro idioma, y un estilo propio puede basarse en uno de ellos.
 */
final class EstilosDeDocx
{
    public const TITULO = 'titulo';
    public const CAPITULO = 'capitulo';
    public const INDICE = 'indice';
    public const TEXTO = 'texto';

    /** Hasta qué nivel un encabezado es un capítulo, como h1 a h3 en un EPUB. */
    private const NIVELES = 3;

    /** @var array<string,array{nombre:string, base:string, nivel:?int}> por el id del estilo */
    private array $estilos = [];

    public function __construct(?\DOMXPath $xml)
    {
        foreach ($xml?->query("//*[local-name()='style']") ?: [] as $estilo) {
            /** @var \DOMElement $estilo */
            $this->estilos[self::atributo($estilo, 'styleId')] = [
                'nombre' => strtolower(self::valor($estilo, 'name') ?? ''),
                'base' => self::valor($estilo, 'basedOn') ?? '',
                'nivel' => self::nivel(self::hijo($estilo, 'pPr')),
            ];
        }
    }

    /** TITULO, CAPITULO, INDICE o TEXTO. */
    public function clase(\DOMElement $parrafo): string
    {
        $propiedades = self::hijo($parrafo, 'pPr');
        $nivel = self::nivel($propiedades);
        $id = $propiedades === null ? '' : self::valor($propiedades, 'pStyle') ?? '';
        // Del estilo del párrafo a aquel en que se basa; sin repetir, por si dos se basan uno en otro.
        for ($vistos = []; $nivel === null && $id !== '' && !isset($vistos[$id]); $id = $this->estilos[$id]['base'] ?? '') {
            $vistos[$id] = true;
            $nombre = $this->estilos[$id]['nombre'] ?? '';
            if ($nombre === 'title') {
                return self::TITULO;
            }
            if (preg_match('/^toc (\d|heading)/', $nombre) === 1) {
                return self::INDICE;
            }
            $nivel = preg_match('/^heading (\d)/', $nombre, $m) === 1 ? (int) $m[1] : $this->estilos[$id]['nivel'] ?? null;
        }
        return $nivel !== null && $nivel <= self::NIVELES ? self::CAPITULO : self::TEXTO;
    }

    /** El nivel de esquema que dicen unas propiedades de párrafo (1 es el más alto), o null; Word cuenta desde 0, y 9 es «texto». */
    private static function nivel(?\DOMElement $propiedades): ?int
    {
        $nivel = $propiedades === null ? null : self::valor($propiedades, 'outlineLvl');
        return $nivel === null ? null : (int) $nivel + 1;
    }

    /** El atributo «val» de un hijo («<w:pStyle w:val="Ttulo1"/>» → «Ttulo1»), o null si no está. */
    private static function valor(\DOMElement $nodo, string $nombre): ?string
    {
        $hijo = self::hijo($nodo, $nombre);
        return $hijo === null ? null : self::atributo($hijo, 'val');
    }

    private static function hijo(\DOMElement $nodo, string $nombre): ?\DOMElement
    {
        foreach ($nodo->childNodes as $hijo) {
            if ($hijo instanceof \DOMElement && $hijo->localName === $nombre) {
                return $hijo;
            }
        }
        return null;
    }

    private static function atributo(\DOMElement $nodo, string $nombre): string
    {
        foreach ($nodo->attributes as $atributo) {
            if ($atributo->localName === $nombre) {
                return (string) $atributo->nodeValue;
            }
        }
        return '';
    }
}
