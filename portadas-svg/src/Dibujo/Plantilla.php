<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo;

use PortadasSvg\Dibujo\Plantillas\Registro;
use PortadasSvg\Dibujo\Rasgos\CodigoDeBarras;
use PortadasSvg\Dibujo\Rasgos\Contratapa;
use PortadasSvg\Dibujo\Rasgos\Escritura;
use PortadasSvg\Dibujo\Rasgos\Formas;
use PortadasSvg\Dibujo\Rasgos\Imagenes;
use PortadasSvg\Dibujo\Rasgos\Lomo;
use PortadasSvg\Dibujo\Rasgos\Paletas;
use PortadasSvg\Dibujo\Rasgos\Parrafos;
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
 * Una plantilla concreta implementa `portada()` y `coloresPorDefecto()`; puede cambiar también la fuente, el ancho
 * medio de letra y los colores del lomo. Las medidas van como constantes, en mm; los tamaños de letra son pares
 * MAX/MIN: el texto empieza en el máximo y baja hasta el mínimo si no cabe.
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
    use Parrafos;
    use Escritura;
    use Formas;
    use Rotulos;
    use Solapas;
    use Titulos;

    /** Espacio entre el borde del corte y el texto. */
    protected const MARGEN = 16.0;

    /** @return array<string, class-string<Plantilla>> */
    public static function disponibles(): array
    {
        return Registro::CLASES;
    }

    public static function crear(string $nombre): self
    {
        return Registro::crear($nombre);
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
}
