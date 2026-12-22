<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/**
 * Qué letras de un texto no tiene la fuente: las que ninguna fuente cubre (no se pueden dibujar a trazos) y las que solo cubren las fuentes extra.
 *
 * Es parte de `MedidorConFuente` (se usa desde él) y usa sus tablas de anchos.
 */
trait LetrasSinFuente
{
    /**
     * Las letras de `texto` que ni las fuentes extra tienen: con `--trazos` no se pueden dibujar. Las que sí
     * tiene alguna fuente extra (y esta no) se dibujan solo con `--trazos`.
     */
    public function sinContorno(string $texto): string
    {
        $faltan = [];
        foreach (Fuentes::trozos($texto, $this->formas) as $trozo) {
            if (isset($this->formas[$trozo])) {
                continue;
            }
            foreach (mb_str_split($this->noCubiertas($trozo)) as $letra) {
                if (!isset($this->extras[mb_ord($letra)])) {
                    $faltan[$letra] = true;
                }
            }
        }

        return implode('', array_keys($faltan));
    }

    /** Las letras de `texto` que la fuente no tiene, sin repetir y en el orden en que salen. */
    public function noCubiertas(string $texto): string
    {
        $faltan = [];
        foreach (mb_str_split($texto) as $letra) {
            $codigo = mb_ord($letra);
            if ($codigo >= 0x20 && !isset($this->anchos[$codigo])) {
                $faltan[$letra] = true;
            }
        }

        return implode('', array_keys($faltan));
    }
}
