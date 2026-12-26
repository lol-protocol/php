<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Texto\Lineas;

/**
 * Lo que sale de «pdftotext -bbox-layout»: el título y el autor del PDF y, de cada página, sus líneas con su lugar. Se lee de a una
 * línea del archivo, que siempre trae un elemento en cada una: un libro largo ocupa muchos megas y como DOM no cabría en memoria.
 *
 * @phpstan-type Renglon array{texto:string, x:float, y:float, hasta:float, alto:float, bloque:int}
 */
final class PaginasDePdf
{
    /** Letras unidas que algunos PDF traen como un solo signo: «ﬁn» no se encontraría al buscar «fin». */
    private const LIGADURAS = ['ﬀ' => 'ff', 'ﬁ' => 'fi', 'ﬂ' => 'fl', 'ﬃ' => 'ffi', 'ﬄ' => 'ffl', 'ﬅ' => 'st', 'ﬆ' => 'st'];

    /** @param list<list<Renglon>> $paginas */
    private function __construct(public readonly string $titulo, public readonly string $autor, public readonly array $paginas)
    {
    }

    public static function leer(string $archivo): self
    {
        $entrada = fopen($archivo, 'r');
        if ($entrada === false) {
            throw new \RuntimeException('No se pudo leer lo que sacó pdftotext.');
        }
        $titulo = $autor = '';
        $paginas = [];
        $pagina = $palabras = [];
        $caja = null;
        $bloque = 0;
        while (($linea = fgets($entrada)) !== false) {
            if (preg_match('/<word [^>]*>(.*)<\/word>/', $linea, $m) === 1) {
                $palabras[] = self::limpio($m[1]);
            } elseif (preg_match('/<line xMin="([\d.-]+)" yMin="([\d.-]+)" xMax="([\d.-]+)" yMax="([\d.-]+)"/', $linea, $m) === 1) {
                $caja = [(float) $m[1], (float) $m[2], (float) $m[3], (float) $m[4]];
                $palabras = [];
            } elseif (str_contains($linea, '</line>') && $caja !== null) {
                $texto = Lineas::unir($palabras);
                $previa = $pagina === [] ? null : $pagina[count($pagina) - 1];
                $renglon = ['texto' => $texto, 'x' => $caja[0], 'y' => $caja[1], 'hasta' => $caja[2], 'alto' => $caja[3] - $caja[1], 'bloque' => $bloque];
                if ($texto !== '' && $previa !== null && self::mismoRenglon($previa, $caja)) {
                    array_pop($pagina);
                    $renglon = ['texto' => "{$previa['texto']} $texto", 'hasta' => $caja[2]] + $previa;
                }
                if ($texto !== '') {
                    $pagina[] = $renglon;
                }
                $caja = null;
            } elseif (str_contains($linea, '<block ')) {
                $bloque++;
            } elseif (str_contains($linea, '</page>')) {
                $paginas[] = $pagina;
                $pagina = [];
            } elseif (preg_match('/<title>(.*)<\/title>/', $linea, $m) === 1) {
                $titulo = self::titulo(self::limpio($m[1]));
            } elseif (preg_match('/<meta name="Author" content="(.*)"\/>/', $linea, $m) === 1) {
                $autor = self::limpio($m[1]);
            }
        }
        fclose($entrada);
        return new self($titulo, $autor, $paginas);
    }

    /**
     * Si una caja sigue a la derecha en el renglón de la anterior: un espacio ancho parte «第一回　甄士隱» en dos. Más lejos es otra columna.
     *
     * @param Renglon $anterior
     * @param array{float,float,float,float} $caja x, y, x final, y final
     */
    private static function mismoRenglon(array $anterior, array $caja): bool
    {
        $hueco = $caja[0] - $anterior['hasta'];
        return abs($caja[1] - $anterior['y']) < 1.0 && $hueco >= 0 && $hueco < $anterior['alto'] * 2.5;
    }

    private static function limpio(string $texto): string
    {
        return Lineas::recortar(strtr(html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8'), self::LIGADURAS));
    }

    /** El título que dice el PDF, o vacío si es el nombre de un archivo, que es lo que ponen muchos programas («Microsoft Word - tesis.doc»). */
    private static function titulo(string $titulo): string
    {
        return preg_match('/^(?:Microsoft Word - .*|untitled|.*\.(?:docx?|odt|rtf|indd|pdf|tex|qxd|pmd))$/iu', $titulo) === 1 ? '' : $titulo;
    }
}
