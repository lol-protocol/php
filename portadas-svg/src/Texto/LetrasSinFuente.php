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
        return Letras::sinRepetir($this->sinContornoEn($texto));
    }

    /** Las letras de `texto` que la fuente no tiene, sin repetir y en el orden en que salen. */
    public function noCubiertas(string $texto): string
    {
        return Letras::sinRepetir($this->letrasNoCubiertas($texto));
    }

    /** @return \Generator<string> */
    private function sinContornoEn(string $texto): \Generator
    {
        foreach (Fuentes::trozos($texto, $this->formas) as $trozo) {
            if (isset($this->formas[$trozo])) {
                continue;
            }
            foreach (mb_str_split($this->noCubiertas($trozo)) as $letra) {
                if (!isset($this->extras[mb_ord($letra)])) {
                    yield $letra;
                }
            }
        }
    }

    /** @return \Generator<string> */
    private function letrasNoCubiertas(string $texto): \Generator
    {
        foreach (mb_str_split($texto) as $letra) {
            $codigo = mb_ord($letra);
            if ($codigo >= 0x20 && !isset($this->anchos[$codigo])) {
                yield $letra;
            }
        }
    }
}
