<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

/** Las medidas del lomo de una plantilla (ver `Lomo`). */
trait MedidasDelLomo
{
    /** Lomo: ancho a partir del cual lleva texto, tamaño del texto (el máximo es también una fracción del ancho) y centrado. */
    /** Lomo: por debajo de este ancho no se escribe el texto. */
    public const LOMO_MINIMO = 3.0;
    protected const LOMO_TAMANO_MAX = 4.5;
    protected const LOMO_TAMANO_MIN = 2.2;
    protected const LOMO_TAMANO_ANCHO = 0.6;
    protected const LOMO_CENTRADO = 0.35;
    /** Lomo: el motivo de la categoría solo cabe si el lomo mide al menos esto; su radio (fracción del ancho del lomo) y el espacio libre hasta el texto. */
    protected const LOMO_MOTIVO_ANCHO_MINIMO = 5.0;
    protected const LOMO_MOTIVO_RADIO = 0.36;
    protected const LOMO_MOTIVO_SEPARACION = 3.0;
    /** Lomo ancho (desde LOMO_MOTIVO_ANCHO_MINIMO): el número del volumen arriba, en grande (tamaño como fracción del ancho y máximo en mm), y el logo de la editorial abajo (lado como fracción del ancho y máximo en mm). */
    protected const LOMO_VOLUMEN_TAMANO = 0.55;
    protected const LOMO_VOLUMEN_TAMANO_MAX = 6.0;
    protected const LOMO_LOGO_LADO = 0.7;
    protected const LOMO_LOGO_LADO_MAX = 12.0;
}
