<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo;

use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Plantillas\Cartel;
use PortadasSvg\Dibujo\Plantillas\Clasica;
use PortadasSvg\Dibujo\Plantillas\Geometrica;
use PortadasSvg\Dibujo\Plantillas\Ilustrada;
use PortadasSvg\Dibujo\Plantillas\Monograma;
use PortadasSvg\Dibujo\Plantillas\Sobria;
use PortadasSvg\Dibujo\Plantillas\Tipografica;
use PortadasSvg\Dibujo\Rasgos\CodigoDeBarras;
use PortadasSvg\Dibujo\Rasgos\Contratapa;
use PortadasSvg\Dibujo\Rasgos\Escritura;
use PortadasSvg\Dibujo\Rasgos\Imagenes;
use PortadasSvg\Dibujo\Rasgos\Lomo;
use PortadasSvg\Dibujo\Rasgos\Paletas;
use PortadasSvg\Dibujo\Rasgos\Rotulos;
use PortadasSvg\Dibujo\Rasgos\Solapas;
use PortadasSvg\Dibujo\Rasgos\Titulos;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Texto\Anchos;
use PortadasSvg\Texto\Fuentes;

/**
 * Plantilla de cubierta: dibuja la portada, la contratapa, el lomo y las solapas.
 *
 * Todo se dibuja con las coordenadas de la cubierta completa (ver Disposicion), pero cada pieza lleva solo
 * sus paneles: así una pieza suelta coincide exactamente con su parte de la cubierta y no arrastra el
 * resto del dibujo.
 *
 * Una plantilla concreta implementa `portada()` y `coloresPorDefecto()`. Puede cambiar también la
 * fuente, el ancho medio de letra y los colores del lomo.
 *
 * Las medidas de la disposición van como constantes, en mm salvo que se diga otra cosa. Los tamaños de
 * letra son pares MAX/MIN: el texto empieza en el máximo y baja hasta el mínimo si no cabe.
 *
 * El texto se mide con la tabla de anchos de la fuente que se incrusta (ver Fuentes y Anchos), y cada
 * pieza lleva incrustadas solo las caras tipográficas que dibuja.
 */
abstract class Plantilla
{
    use CodigoDeBarras;
    use Contratapa;
    use Imagenes;
    use Lomo;
    use Paletas;
    use Escritura;
    use Rotulos;
    use Solapas;
    use Titulos;

    /** Espacio entre el borde del corte y el texto. */
    protected const MARGEN = 16.0;

    /** @return array<string, class-string<Plantilla>> */
    public static function disponibles(): array
    {
        return ['clasica' => Clasica::class, 'sobria' => Sobria::class, 'tipografica' => Tipografica::class, 'ilustrada' => Ilustrada::class, 'cartel' => Cartel::class, 'geometrica' => Geometrica::class, 'monograma' => Monograma::class];
    }

    public static function crear(string $nombre): self
    {
        $clase = self::disponibles()[$nombre] ?? null;
        if ($clase === null) {
            throw new \InvalidArgumentException("Plantilla desconocida: '$nombre'. Disponibles: " . implode(', ', array_keys(self::disponibles())) . '.');
        }

        return new $clase();
    }

    /** Adorno de la tradición del libro. */
    protected function adorno(Libro $libro): Adorno
    {
        return Adorno::de($libro->tradicion);
    }

    /**
     * Dibuja una vista (ver Disposicion::vista): el fondo de esa zona y solo los paneles que caen en ella.
     * Sin argumento, dibuja todo: la cubierta completa con sus solapas, si las tiene.
     */
    public function dibujar(Libro $libro, Disposicion $medidas, string $vista = 'sobrelomo'): string
    {
        $this->usadas = [];
        $this->trazos()->reiniciar();
        $paneles = '';
        foreach ($medidas->paneles($vista) as $panel) {
            $zona = $medidas->pieza($panel);
            $paneles .= match ($panel) {
                'portada' => $this->marcaDeAgua($libro, $zona) . $this->portada($libro, $zona),
                'contratapa' => $this->contratapa($libro, $zona),
                'lomo' => $this->lomo($libro, $zona),
                'solapa-contratapa' => $this->solapa($libro->textos->solapaContratapa, $libro, $zona),
                'solapa-portada' => $this->solapa($libro->textos->solapaPortada, $libro, $zona),
                default => throw new \LogicException("Panel sin dibujar: '$panel'."),
            };
        }

        return ($libro->degradado?->defs($medidas->lienzo()) ?? '')
            . ($this->textoATrazos ? $this->trazos()->defs() : Fuentes::estilo($this->usadas))
            . $this->rectangulo($medidas->vista($vista), ['fill' => $this->relleno($libro)])
            . $paneles;
    }

    /** Dibuja la portada dentro de su panel de corte. */
    abstract protected function portada(Libro $libro, Rectangulo $panel): string;

    /** Familia tipográfica de la plantilla: `serif` o `sans` (ver Fuentes). */
    public function familia(): string
    {
        return 'serif';
    }

    /**
     * Relleno del fondo: el color sólido, o una referencia al degradado de la cubierta. El lomo lo
     * comparte, así que el degradado no se corta en el lomo.
     */
    protected function relleno(Libro $libro): string
    {
        return $libro->degradado === null ? $libro->colores['fondo'] : 'url(#' . Degradado::ID . ')';
    }

    /**
     * Relleno y color del texto del lomo.
     *
     * @return array{fondo: string, texto: string}
     */
    protected function coloresLomo(Libro $libro): array
    {
        return ['fondo' => $this->relleno($libro), 'texto' => $libro->colores['texto']];
    }

    /** El friso de la tradición del libro en `zona`; si no tiene adorno propio, lo que se dibuje en su lugar (`alternativa`). */
    protected function frisoOAlternativa(Libro $libro, Rectangulo $zona, string $alternativa): string
    {
        $friso = $this->adorno($libro)->friso($zona, $libro->colores['acento']);

        return $friso === '' ? $alternativa : $friso;
    }

    /** @param array<string, float|int|string> $estilo */
    protected function rectangulo(Rectangulo $zona, array $estilo): string
    {
        return Svg::elemento('rect', ['x' => $zona->x, 'y' => $zona->y, 'width' => $zona->ancho, 'height' => $zona->alto] + $estilo);
    }

    protected function linea(float $x1, float $y1, float $x2, float $y2, string $color, float $grosor): string
    {
        return Svg::elemento('line', ['x1' => $x1, 'y1' => $y1, 'x2' => $x2, 'y2' => $y2, 'stroke' => $color, 'stroke-width' => $grosor]);
    }
}
