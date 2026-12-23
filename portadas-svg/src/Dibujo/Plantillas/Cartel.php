<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Plantillas;

use PortadasSvg\Apoyo\Mayusculas;
use PortadasSvg\Apoyo\Partes;
use PortadasSvg\Dibujo\Color;
use PortadasSvg\Dibujo\EstiloDelAutor;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Texto\TamanoDeLetra;
use PortadasSvg\Texto\Texto;

/**
 * Libro en cartel: un título enorme en negrita, en mayúsculas, sobre el color de acento a todo lo ancho, y el autor
 * debajo. Sin adornos de tradición: lo único que dibuja es letra.
 */
final class Cartel extends Plantilla
{
    use MedidasDelCartel;

    /** El cartel es solo letra: no dibuja la imagen del libro. */
    public function dibujaImagen(): bool
    {
        return false;
    }

    protected const COLORES = ['fondo' => '#f4f1ea', 'texto' => '#16161a', 'acento' => '#e8452c'];

    /** Saturación y luminosidad de cada color de un libro con categoría; el tono lo da la categoría. */
    protected const PALETA = ['fondo' => [0.30, 0.94], 'texto' => [0.30, 0.10], 'acento' => [0.52, 0.36]];

    public function familia(): string
    {
        return 'sans';
    }

    protected function portada(Libro $libro, Rectangulo $panel): string
    {
        $colores = $libro->colores;
        $sangrado = $libro->formato->sangrado;
        $x = $panel->x + self::MARGEN;
        $ancho = $panel->ancho - 2 * self::MARGEN;

        $svg = $this->cabecera($libro, $x, $ancho, $panel->y + self::CABECERA_Y);

        // La banda llega a los dos bordes del papel. El título se pinta con el color del fondo para que se lea sobre el acento.
        $banda = new Rectangulo($panel->x, $panel->y + $panel->alto * self::BANDA_Y, $panel->ancho + $sangrado, $panel->alto * self::BANDA_ALTO);
        $svg .= $this->rectangulo($banda, ['fill' => $colores['acento']]);
        $colorDelTitulo = Color::contraste($colores['acento'], $colores['fondo']) >= Color::contraste($colores['acento'], $colores['texto']) ? $colores['fondo'] : $colores['texto'];
        $estilo = ['font-weight' => 'bold'];
        $alto = $banda->alto - 2 * self::TITULO_MARGEN;
        $titulo = Texto::ajustar($libro->textos->titulo, $ancho, $alto, new TamanoDeLetra(self::TITULO_TAMANO_MAX, self::TITULO_TAMANO_MIN), $this->medidaDe($estilo), self::INTERLINEADO, true);
        $svg .= $this->parrafo($titulo['lineas'], $x, $this->baseline($banda->y + self::TITULO_MARGEN, $alto, count($titulo['lineas']), $titulo['tamano']), $titulo['tamano'], 'start', $colorDelTitulo, $estilo);

        return $svg . $this->pie($libro, $panel, $x, $ancho, $banda);
    }

    /** La colección y el volumen, en mayúsculas espaciadas y subrayadas con una regla fina: equilibra la franja vacía de arriba. */
    private function cabecera(Libro $libro, float $x, float $ancho, float $base): string
    {
        $texto = Partes::unir([$libro->textos->coleccion, $this->rotuloDeVolumen($libro)]);
        if ($texto === '') {
            return '';
        }

        return $this->rotulo(Mayusculas::de($texto, $libro->idioma), $x, $base, $ancho, new TamanoDeLetra(self::CABECERA_TAMANO_MAX, self::CABECERA_TAMANO_MIN), 'start', $libro->colores['texto'], ['letter-spacing' => self::CABECERA_ESPACIADO])
            . $this->linea($x, $base + self::CABECERA_REGLA, $x + $ancho, $base + self::CABECERA_REGLA, $libro->colores['acento'], self::CABECERA_REGLA_GROSOR);
    }

    /** La contratapa repite la franja de acento de la portada, arriba y a sangre. */
    protected function contratapa(Libro $libro, Rectangulo $panel): string
    {
        $sangrado = $libro->formato->sangrado;
        $izquierda = $libro->formato->solapas > 0.0 ? 0.0 : $sangrado;
        $franja = new Rectangulo($panel->x - $izquierda, $panel->y - $sangrado, $panel->ancho + $izquierda, self::CONTRATAPA_FRANJA + $sangrado);

        return $this->rectangulo($franja, ['fill' => $libro->colores['acento']]) . parent::contratapa($libro, $panel);
    }

    private function pie(Libro $libro, Rectangulo $panel, float $x, float $ancho, Rectangulo $banda): string
    {
        $colores = $libro->colores;
        $svg = '';
        if ($libro->textos->subtitulo !== '') {
            $arriba = $banda->y + $banda->alto + self::SUBTITULO_ARRIBA;
            $svg .= $this->rotulo($libro->textos->subtitulo, $x, $arriba + self::SUBTITULO_TAMANO_MAX * self::ASCENDENTE, $ancho, new TamanoDeLetra(self::SUBTITULO_TAMANO_MAX, self::SUBTITULO_TAMANO_MIN), 'start', $colores['texto']);
        }
        $autorY = $panel->y + $panel->alto - self::MARGEN - self::AUTOR_ARRIBA_DEL_MARGEN;
        $svg .= $this->autorYTraductor($libro, $x, $autorY, $ancho, 'start', self::TRADUCTOR_SEPARACION, new EstiloDelAutor(max: self::AUTOR_TAMANO_MAX, min: self::AUTOR_TAMANO_MIN, espaciado: self::AUTOR_ESPACIADO, color: $colores['texto'], estilo: ['font-weight' => 'bold']));

        // La colección y el volumen ya van arriba: el pie solo lleva la editorial.
        return $libro->textos->editorial === '' ? $svg : $svg . $this->rotulo($libro->textos->editorial, $x, $panel->y + $panel->alto - self::MARGEN / 2 + 2.0, $ancho, new TamanoDeLetra(self::PIE_TAMANO_MAX, self::PIE_TAMANO_MIN), 'start', $colores['texto']);
    }
}
