<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

use PortadasSvg\Apoyo\Mayusculas;
use PortadasSvg\Dibujo\Svg;
use PortadasSvg\Libro\Frases;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Texto\Anchos;
use PortadasSvg\Texto\Fuentes;
use PortadasSvg\Texto\MedidorConFuente;
use PortadasSvg\Texto\Texto;
use PortadasSvg\Texto\TextoATrazos;

/**
 * El texto de una plantilla: medir con la cara que se incrusta, y escribir rótulos de una línea, párrafos, títulos con su subtítulo, el autor, el traductor y el volumen, con la fuente incrustada o a trazos.
 *
 * Es parte de `Plantilla` (se usa desde ella) y se apoya en sus demás ayudas.
 */
trait Rotulos
{
    /** Distancia entre líneas, en múltiplos del tamaño de letra. */
    protected const INTERLINEADO = 1.35;

    /** Parte de una letra que queda sobre la línea base y parte que baja de ella, en múltiplos del tamaño de letra. */
    protected const ASCENDENTE = 0.8;

    protected const DESCENDENTE = 0.2;

    /** Subtítulo: espacio libre mínimo bajo el título, y fracción del tamaño del título que se deja libre. */
    protected const SUBTITULO_ESPACIO_MIN = 3.0;

    protected const SUBTITULO_ESPACIO = 0.35;

    /** Subtítulo: tamaño mínimo de letra, el mismo en todas las plantillas. */
    protected const SUBTITULO_TAMANO_MIN = 3.2;

    /** Rótulo del traductor: tamaño máximo y mínimo, el mismo en todas las plantillas. */
    protected const TRADUCTOR_TAMANO_MAX = 3.4;

    protected const TRADUCTOR_TAMANO_MIN = 2.4;

    /**
     * Caras tipográficas que ha dibujado la pieza en curso, con todo el texto escrito con cada una. Se vacía
     * en cada `dibujar`.
     *
     * @var array<string, array{familia: string, estilo: string, peso: int, texto: string}>
     */
    private array $usadas = [];

    /**
     * Con `true`, el texto no se escribe con la fuente sino como contornos: cada letra es un trazado, y la
     * pieza no depende de ninguna fuente. Se ve igual en cualquier visor, pero el texto ya no se puede
     * seleccionar ni buscar.
     */
    public bool $textoATrazos = false;

    private ?TextoATrazos $trazos = null;

    private function trazos(): TextoATrazos
    {
        return $this->trazos ??= new TextoATrazos();
    }

    /**
     * Atributos de la letra de la cita de la contratapa: cursiva en la serif. La plantilla sans la escribe en
     * redonda, porque no incrusta su cursiva.
     *
     * @return array<string, string>
     */
    protected function estiloDeCita(): array
    {
        return $this->familia() === 'serif' ? ['font-style' => 'italic'] : [];
    }

    /**
     * Medida de la cara con la que se escribe un texto, según sus atributos `font-style` y `font-weight`.
     * Es la misma cara que se incrusta y que se pinta, así que lo que se mide es lo que se ve.
     *
     * @param array<string, float|int|string> $extra
     */
    public function medidaDe(array $extra = []): MedidorConFuente
    {
        return Anchos::de($this->familia(), self::estiloDe($extra), self::pesoDe($extra));
    }

    /** @param array<string, float|int|string> $extra */
    private static function estiloDe(array $extra): string
    {
        return ($extra['font-style'] ?? 'normal') === 'italic' ? 'italic' : 'normal';
    }

    /**
     * Peso de la letra de `font-weight`: las palabras de CSS (`normal`, `bold`, `lighter`, `bolder`) o un número de
     * 1 a 1000. `lighter` y `bolder` no dependen del texto de alrededor, así que valen 400 y 700.
     *
     * @param array<string, float|int|string> $extra
     */
    private static function pesoDe(array $extra): int
    {
        $peso = $extra['font-weight'] ?? 400;
        $palabras = ['normal' => 400, 'lighter' => 400, 'bold' => 700, 'bolder' => 700];
        if (is_string($peso) && isset($palabras[$peso])) {
            return $palabras[$peso];
        }
        if (is_numeric($peso) && $peso >= 1 && $peso <= 1000) {
            return (int) $peso;
        }

        throw new \InvalidArgumentException("font-weight no válido: «{$peso}». Usa normal, bold, lighter, bolder o un número de 1 a 1000.");
    }

    /**
     * Anota que se va a pintar este texto con esta cara, para incrustar solo los trozos de fuente que hacen
     * falta.
     *
     * @param array<string, float|int|string> $extra
     */
    private function usar(array $extra, string $texto): void
    {
        $estilo = self::estiloDe($extra);
        $peso = self::pesoDe($extra);
        $clave = "{$this->familia()}/$estilo/$peso";
        $antes = $this->usadas[$clave]['texto'] ?? '';
        $this->usadas[$clave] = ['familia' => $this->familia(), 'estilo' => $estilo, 'peso' => $peso, 'texto' => $antes . $texto];
    }

    /** «Vol. 3» en el idioma del libro, o vacío si no es de una serie. */
    protected function rotuloDeVolumen(Libro $libro): string
    {
        return $libro->textos->volumen === '' ? '' : Frases::texto($libro->idioma, 'volumen', ['n' => $libro->textos->volumen]);
    }

    /**
     * El autor en mayúsculas de su idioma, espaciado, en una línea que cabe en `ancho`.
     *
     * @param array{float, float, float} $tamano tamaño máximo, tamaño mínimo y espaciado entre letras (mm)
     * @param array<string, float|int|string> $extra atributos extra, como font-weight
     */
    protected function rotuloDelAutor(Libro $libro, float $x, float $y, float $ancho, array $tamano, string $anclaje, string $color, array $extra = []): string
    {
        return $this->rotulo(Mayusculas::de($libro->textos->autor, $libro->idioma), $x, $y, $ancho, $tamano[0], $tamano[1], $anclaje, $color, ['letter-spacing' => $tamano[2]] + $extra);
    }

    /**
     * «Traducción de …» en una línea que cabe en `ancho`, o vacío si el libro no tiene traductor.
     *
     * @param array<string, float|int|string> $extra atributos extra, como font-style
     */
    protected function rotuloDelTraductor(Libro $libro, float $x, float $y, float $ancho, string $anclaje, array $extra = []): string
    {
        if ($libro->textos->traductor === '') {
            return '';
        }

        return $this->rotulo(Frases::texto($libro->idioma, 'traduccion_rotulo', ['traductor' => $libro->textos->traductor]), $x, $y, $ancho, self::TRADUCTOR_TAMANO_MAX, self::TRADUCTOR_TAMANO_MIN, $anclaje, $libro->colores['texto'], $extra);
    }

    /**
     * Una línea de texto que cabe en `ancho`: baja de `tamanoMax` a `tamanoMin` y, si ni así cabe, la
     * recorta con «…». El `letter-spacing` de `$extra` cuenta en el ancho.
     *
     * @param array<string, float|int|string> $extra atributos extra, como letter-spacing o font-style
     */
    protected function rotulo(string $texto, float $x, float $y, float $ancho, float $tamanoMax, float $tamanoMin, string $anclaje, string $color, array $extra = []): string
    {
        $espaciado = (float) ($extra['letter-spacing'] ?? 0.0);
        $ajuste = Texto::unaLinea($texto, $ancho, $tamanoMax, $tamanoMin, $this->medidaDe($extra), $espaciado);

        return $this->parrafo([$ajuste['texto']], $x, $y, $ajuste['tamano'], $anclaje, $color, $extra, $ancho);
    }

    /**
     * Texto de varias líneas con la primera línea base en (x, y). Una línea vacía deja un hueco. Con `$caja` (el ancho de
     * la caja donde empieza en `x`), un párrafo de derecha a izquierda se alinea a su borde derecho.
     *
     * @param list<string> $lineas
     * @param array<string, float|int|string> $extra
     */
    protected function parrafo(array $lineas, float $x, float $y, float $tamano, string $anclaje, string $color, array $extra = [], float $caja = 0.0): string
    {
        // Un párrafo que se lee de derecha a izquierda se alinea al borde derecho de su caja, no al izquierdo.
        if ($caja > 0.0 && $anclaje === 'start' && TextoATrazos::esDerechaAIzquierda(implode(' ', $lineas))) {
            $x += $caja;
            $anclaje = 'end';
        }
        $this->usar($extra, implode('', $lineas));
        if ($this->textoATrazos) {
            return $this->trazos()->escribir($lineas, $x, $y, $tamano, $anclaje, $color, $this->familia(), self::estiloDe($extra), self::pesoDe($extra), $this->medidaDe($extra), (float) ($extra['letter-spacing'] ?? 0.0), self::INTERLINEADO);
        }

        return Svg::elemento('text', [
            'x' => $x,
            'y' => $y,
            'font-family' => Fuentes::pila($this->familia()),
            'font-size' => $tamano,
            'text-anchor' => $anclaje,
            'fill' => $color,
        ] + $extra, Svg::lineas($lineas, $x, $tamano, self::INTERLINEADO));
    }

    /**
     * Línea base de la primera línea para que un bloque de `lineas` líneas quede centrado en la zona
     * que va de `y` a `y + alto`.
     */
    protected function baseline(float $y, float $alto, int $lineas, float $tamano): float
    {
        $visible = ($lineas - 1) * $tamano * self::INTERLINEADO + $tamano;

        return $y + ($alto - $visible) / 2 + $tamano * self::ASCENDENTE;
    }

    /**
     * El título de la portada y, si hay, el subtítulo debajo, ajustados a su zona y con el reparto en líneas
     * parejas. El título empieza en `$arriba` o, con `$centrar`, se centra en la zona de `$alto` que empieza ahí.
     *
     * @param array{max: float, min: float, estilo: array<string, string>, color: string} $titulo tamaños de letra (de `max` a `min`), atributos y color
     * @param array{alto: float, max: float, estilo: array<string, string>, color: string} $subtitulo alto disponible, tamaño máximo (el mínimo es SUBTITULO_TAMANO_MIN), atributos y color
     */
    protected function tituloYSubtitulo(Libro $libro, float $x, float $ancho, string $anclaje, float $arriba, float $alto, bool $centrar, array $titulo, array $subtitulo): string
    {
        $ajuste = Texto::ajustar($libro->textos->titulo, $ancho, $alto, $titulo['max'], $titulo['min'], $this->medidaDe($titulo['estilo']), self::INTERLINEADO, true);
        $y = $centrar ? $this->baseline($arriba, $alto, count($ajuste['lineas']), $ajuste['tamano']) : $arriba + $ajuste['tamano'] * self::ASCENDENTE;
        $svg = $this->parrafo($ajuste['lineas'], $x, $y, $ajuste['tamano'], $anclaje, $titulo['color'], $titulo['estilo']);
        if ($libro->textos->subtitulo === '') {
            return $svg;
        }

        $fin = $y + (count($ajuste['lineas']) - 1) * $ajuste['tamano'] * self::INTERLINEADO;
        $menor = Texto::ajustar($libro->textos->subtitulo, $ancho, $subtitulo['alto'], $subtitulo['max'], self::SUBTITULO_TAMANO_MIN, $this->medidaDe($subtitulo['estilo']), self::INTERLINEADO, true);

        return $svg . $this->parrafo($menor['lineas'], $x, $this->bajoElTitulo($fin, $ajuste['tamano'], $menor['tamano']), $menor['tamano'], $anclaje, $subtitulo['color'], $subtitulo['estilo']);
    }

    /**
     * Línea base del subtítulo. Bajo la última línea del título deja un espacio libre proporcional al
     * tamaño del título, además de lo que el título baja de su línea base y lo que el subtítulo sube
     * sobre la suya: así un título grande no queda pegado al subtítulo.
     */
    protected function bajoElTitulo(float $baseTitulo, float $tamanoTitulo, float $tamanoSubtitulo): float
    {
        $libre = max(self::SUBTITULO_ESPACIO_MIN, $tamanoTitulo * self::SUBTITULO_ESPACIO);

        return $baseTitulo + $tamanoTitulo * self::DESCENDENTE + $libre + $tamanoSubtitulo * self::ASCENDENTE;
    }
}
