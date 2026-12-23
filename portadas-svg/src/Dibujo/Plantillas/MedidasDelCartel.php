<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Plantillas;

/**
 * Las medidas del cartel, en mm salvo que se diga otra cosa: la banda de acento, el título, el subtítulo, el autor, la cabecera, la franja de la contratapa y el traductor.
 *
 * Es parte de `Cartel` (se usa desde ella).
 */
trait MedidasDelCartel
{
    /** Banda de acento: distancia al borde superior del corte y fracción del alto que ocupa. */
    private const BANDA_Y = 0.16;
    private const BANDA_ALTO = 0.5;
    /** Título dentro de la banda: margen interior y tamaño. */
    private const TITULO_MARGEN = 8.0;
    private const TITULO_TAMANO_MAX = 22.0;
    private const TITULO_TAMANO_MIN = 8.0;
    /** Subtítulo bajo la banda: alto disponible y tamaño. */
    private const SUBTITULO_ARRIBA = 8.0;
    private const SUBTITULO_TAMANO_MAX = 5.0;
    /** Autor: distancia de su línea base al margen inferior, tamaño y espaciado entre letras. */
    private const AUTOR_ARRIBA_DEL_MARGEN = 6.0;
    private const AUTOR_TAMANO_MAX = 6.0;
    private const AUTOR_TAMANO_MIN = 3.4;
    private const AUTOR_ESPACIADO = 1.6;
    /** Línea de arriba con la colección y el volumen: distancia de su línea base al borde superior del corte, tamaño y espaciado, y separación de la regla fina que la subraya. */
    private const CABECERA_Y = 19.0;
    private const CABECERA_TAMANO_MAX = 3.2;
    private const CABECERA_TAMANO_MIN = 2.4;
    private const CABECERA_ESPACIADO = 1.4;
    private const CABECERA_REGLA = 3.4;
    private const CABECERA_REGLA_GROSOR = 0.35;
    /** Contratapa: alto de la franja de acento que sube hasta el borde del papel. */
    private const CONTRATAPA_FRANJA = 9.0;
    /** Traductor: separación bajo el autor y tamaño. */
    private const TRADUCTOR_SEPARACION = 6.0;
}
