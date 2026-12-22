<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

/**
 * Las medidas de la contratapa, en mm salvo que se diga otra cosa: la raya o el friso de arriba, el texto, la cita, la marca de agua, el motivo, el logo, el pie y el hueco del código de barras.
 *
 * Es parte de `Contratapa` (se usa desde ella).
 */
trait MedidasDeContratapa
{
    /** Contratapa: raya de acento (distancia al borde superior del corte, largo y grosor). */
    protected const CONTRATAPA_RAYA_Y = 22.0;
    protected const CONTRATAPA_RAYA_LARGO = 12.0;
    protected const CONTRATAPA_RAYA_GROSOR = 0.8;
    /** Contratapa: friso del adorno de la tradición, que sustituye a la raya (distancia al borde superior, ancho y alto). */
    protected const CONTRATAPA_FRISO_Y = 17.0;
    protected const CONTRATAPA_FRISO_ANCHO = 36.0;
    protected const CONTRATAPA_FRISO_ALTO = 5.0;
    /** Contratapa corta: marca de agua con el emblema de la tradición (radio, altura de su centro como fracción del alto, opacidad y grosor de línea). */
    protected const CONTRATAPA_TEXTO_SEPARACION = 8.0;
    protected const CONTRATAPA_MARCA_RADIO = 24.0;
    protected const CONTRATAPA_MARCA_Y = 0.64;
    protected const CONTRATAPA_MARCA_OPACIDAD = 0.3;
    protected const CONTRATAPA_MARCA_TRAZO = 0.25;
    /** Contratapa: motivo de la categoría, abajo a la izquierda sobre el pie (radio y distancia de su centro al borde inferior). */
    protected const CONTRATAPA_MOTIVO_RADIO = 6.5;
    protected const CONTRATAPA_MOTIVO_Y = 30.0;
    /** Contratapa: dónde empieza el texto desde el borde superior, qué fracción del alto puede ocupar y su tamaño. */
    protected const CONTRATAPA_TEXTO_Y = 34.0;
    protected const CONTRATAPA_TEXTO_ALTO = 0.5;
    protected const CONTRATAPA_TAMANO_MAX = 4.2;
    protected const CONTRATAPA_TAMANO_MIN = 2.8;
    /** Contratapa: la cita que la abre (alto máximo, tamaño, espacio libre bajo ella) y la línea de su autor (tamaño y separación). */
    protected const CITA_ALTO = 34.0;
    protected const CITA_TAMANO_MAX = 5.6;
    protected const CITA_TAMANO_MIN = 3.4;
    protected const CITA_SEPARACION = 8.0;
    protected const CITA_AUTOR_TAMANO = 3.2;
    protected const CITA_AUTOR_SEPARACION = 3.0;
    /** Pie con editorial y colección: distancia de su línea base al borde inferior del corte, y tamaño. */
    protected const PIE_Y = 12.0;
    protected const PIE_TAMANO_MAX = 3.2;
    protected const PIE_TAMANO_MIN = 2.4;
    /** Logo de la editorial en la contratapa: ancho y alto máximos, y distancia de su borde superior al del corte. */
    protected const LOGO_ANCHO = 26.0;
    protected const LOGO_ALTO = 12.0;
    protected const LOGO_Y = 10.0;
    /** Hueco del código de barras: ancho, alto, distancia de su borde superior al borde inferior del corte, y espacio libre hasta el pie. */
    protected const CODIGO_ANCHO = 42.0;
    protected const CODIGO_ALTO = 26.0;
    protected const CODIGO_Y = 38.0;
    protected const CODIGO_SEPARACION = 4.0;
    /** ISBN: separación sobre el hueco del código y tamaño. */
    protected const ISBN_SEPARACION = 3.0;
    protected const ISBN_TAMANO_MAX = 2.8;
    protected const ISBN_TAMANO_MIN = 2.0;
}
