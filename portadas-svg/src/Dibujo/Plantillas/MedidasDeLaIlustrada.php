<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Plantillas;

/**
 * Las medidas de la plantilla ilustrada, en mm salvo que se diga otra cosa: la imagen, los anillos sin imagen, el título, el subtítulo, el autor y el filete.
 *
 * Es parte de `Ilustrada` (se usa desde ella).
 */
trait MedidasDeLaIlustrada
{
    /** Fracción del alto de la portada que ocupa la imagen. */
    private const IMAGEN_ALTO = 0.58;
    /** Sin imagen: anillos concéntricos tenues (el mayor, como fracción del ancho y sin salirse de la zona), el emblema dentro de ellos (fracción del anillo mayor) y su trazo. */
    private const ANILLO_RADIO = 0.43;
    private const ANILLO_MARGEN = 6.0;
    private const ANILLO_INTERIOR = 0.78;
    private const ANILLO_OPACIDAD = 0.35;
    private const ANILLO_TRAZO = 0.3;
    private const EMBLEMA_RADIO = 0.55;
    private const EMBLEMA_TRAZO = 0.5;
    private const CENTRO_RADIO = 1.2;
    /** Título: alto disponible bajo la imagen (fracción del alto de la portada) y tamaño. */
    private const TITULO_ALTO = 0.2;
    private const TITULO_ARRIBA = 6.0;
    private const TITULO_TAMANO_MAX = 12.0;
    private const TITULO_TAMANO_MIN = 6.0;
    /** Subtítulo: alto disponible y tamaño. */
    private const SUBTITULO_ALTO = 12.0;
    private const SUBTITULO_TAMANO_MAX = 4.2;
    /** Autor: distancia de su línea base al margen inferior, tamaño y espaciado entre letras. */
    private const AUTOR_ARRIBA_DEL_MARGEN = 4.0;
    private const AUTOR_TAMANO_MAX = 4.4;
    private const AUTOR_TAMANO_MIN = 3.0;
    private const AUTOR_ESPACIADO = 0.9;
    /** Línea de acento entre la imagen y el título: grosor. */
    private const FILETE_ALTO = 1.2;
}
