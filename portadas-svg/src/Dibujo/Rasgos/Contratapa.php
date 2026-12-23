<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

use PortadasSvg\Dibujo\Adornos\Motivo;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Dibujo\Svg;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Texto\TamanoDeLetra;
use PortadasSvg\Texto\Texto;

/**
 * La contratapa de una plantilla: friso o raya, cita, texto, emblema de marca de agua, motivo, logo, pie y hueco del código de barras.
 *
 * Es parte de `Plantilla` (se usa desde ella) y se apoya en sus ayudas de texto y de dibujo.
 */
trait Contratapa
{
    use MedidasDeContratapa;

    protected function contratapa(Libro $libro, Rectangulo $panel): string
    {
        $x = $panel->x + self::MARGEN;
        $ancho = $panel->ancho - 2 * self::MARGEN;
        [$texto, $fin] = $this->textosDeLaContratapa($libro, $panel, $x, $ancho);

        return $this->cabeceraDeLaContratapa($libro, $panel, $x)
            . $texto
            . $this->adornosDeLaContratapa($libro, $panel, $x, $fin)
            . $this->pieDeLaContratapa($libro, $panel, $x, $ancho);
    }

    /** Arriba, el friso de la tradición; si no tiene, una raya de acento. */
    private function cabeceraDeLaContratapa(Libro $libro, Rectangulo $panel, float $x): string
    {
        $raya = $this->linea($x, $panel->y + self::CONTRATAPA_RAYA_Y, $x + self::CONTRATAPA_RAYA_LARGO, $panel->y + self::CONTRATAPA_RAYA_Y, $libro->colores['acento'], self::CONTRATAPA_RAYA_GROSOR);

        return $this->frisoOAlternativa($libro, new Rectangulo($x, $panel->y + self::CONTRATAPA_FRISO_Y, self::CONTRATAPA_FRISO_ANCHO, self::CONTRATAPA_FRISO_ALTO), $raya);
    }

    /**
     * La cita que abre la contratapa (más grande, con la letra propia de la plantilla y firmada por el autor) y el texto.
     *
     * @return array{string, float} el SVG y la `y` donde termina el texto
     */
    private function textosDeLaContratapa(Libro $libro, Rectangulo $panel, float $x, float $ancho): array
    {
        $colores = $libro->colores;
        $svg = '';
        $y = $panel->y + self::CONTRATAPA_TEXTO_Y;
        $alto = $panel->alto * self::CONTRATAPA_TEXTO_ALTO;
        if ($libro->textos->cita !== '') {
            $estilo = $this->estiloDeCita();
            $cita = Texto::ajustar('«' . $libro->textos->cita . '»', $ancho, self::CITA_ALTO, new TamanoDeLetra(self::CITA_TAMANO_MAX, self::CITA_TAMANO_MIN), $this->medidaDe($estilo), self::INTERLINEADO, true);
            $svg .= $this->parrafo($cita['lineas'], $x, $y + $cita['tamano'] * self::ASCENDENTE, $cita['tamano'], 'start', $colores['texto'], $estilo);
            $firma = $y + $cita['tamano'] * self::ASCENDENTE + (count($cita['lineas']) - 1) * $cita['tamano'] * self::INTERLINEADO + $cita['tamano'] * self::DESCENDENTE + self::CITA_AUTOR_SEPARACION + self::CITA_AUTOR_TAMANO * self::ASCENDENTE;
            $svg .= $this->rotulo('— ' . $libro->textos->autor, $x, $firma, $ancho, new TamanoDeLetra(self::CITA_AUTOR_TAMANO, self::CONTRATAPA_TAMANO_MIN), 'start', $colores['acento']);
            $gastado = $firma + self::CITA_AUTOR_TAMANO * self::DESCENDENTE + self::CITA_SEPARACION - $y;
            $y += $gastado;
            $alto -= $gastado;
        }
        $fin = $y;
        if ($libro->textos->contratapa !== '') {
            $texto = Texto::ajustar($libro->textos->contratapa, $ancho, $alto, new TamanoDeLetra(self::CONTRATAPA_TAMANO_MAX, self::CONTRATAPA_TAMANO_MIN), $this->medidaDe(), self::INTERLINEADO);
            $svg .= $this->parrafo($texto['lineas'], $x, $y + $texto['tamano'] * self::ASCENDENTE, $texto['tamano'], 'start', $colores['texto'], [], $ancho);
            $fin = $y + count($texto['lineas']) * $texto['tamano'] * self::INTERLINEADO;
        }

        return [$svg, $fin];
    }

    /**
     * Una contratapa con poco texto queda vacía: el emblema de la tradición, muy tenue, llena el hueco (solo si cabe
     * sin tocar el texto, que termina en `$fin`). Abajo a la izquierda, el motivo de la categoría; arriba a la derecha, el logo.
     */
    private function adornosDeLaContratapa(Libro $libro, Rectangulo $panel, float $x, float $fin): string
    {
        $svg = '';
        $centro = $panel->y + $panel->alto * self::CONTRATAPA_MARCA_Y;
        if ($libro->tradicion !== null && $centro - self::CONTRATAPA_MARCA_RADIO > $fin + self::CONTRATAPA_TEXTO_SEPARACION) {
            $svg .= Svg::elemento('g', ['opacity' => self::CONTRATAPA_MARCA_OPACIDAD], $this->adorno($libro)->emblema($panel->x + $panel->ancho / 2, $centro, self::CONTRATAPA_MARCA_RADIO, $libro->colores['acento'], self::CONTRATAPA_MARCA_TRAZO));
        }
        if ($libro->categoria !== null) {
            $svg .= Motivo::dibujar($libro->categoria, $x + self::CONTRATAPA_MOTIVO_RADIO, $panel->y + $panel->alto - self::CONTRATAPA_MOTIVO_Y, self::CONTRATAPA_MOTIVO_RADIO, $libro->colores['acento']);
        }
        if ($libro->logo !== null) {
            $svg .= $this->imagen($libro->logo, new Rectangulo($panel->x + $panel->ancho - self::MARGEN - self::LOGO_ANCHO, $panel->y + self::LOGO_Y, self::LOGO_ANCHO, self::LOGO_ALTO), 'xMaxYMid meet');
        }

        return $svg;
    }
}
