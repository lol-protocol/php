<?php

declare(strict_types=1);

namespace PortadasSvg\Salida;

use PortadasSvg\Apoyo\Mayusculas;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Libro;

/** Cuándo un libro tiene que salir a trazos aunque no se haya pedido. */
final class RequiereTrazos
{
    /** Si algún texto del libro usa letras que solo tienen las fuentes extra o las palabras compuestas de antemano. */
    public static function de(Libro $libro): bool
    {
        $medida = Plantilla::crear($libro->plantilla)->medidaDe();
        $textos = [...$libro->textos->todos(), Mayusculas::de($libro->textos->autor, $libro->idioma)];
        foreach ($textos as $texto) {
            if ($medida->noCubiertas($texto) !== $medida->sinContorno($texto)) {
                return true;
            }
        }

        return false;
    }
}
