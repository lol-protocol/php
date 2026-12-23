<?php

declare(strict_types=1);

namespace App\Respaldo;

/** Una constante y un metodo de RespaldoDeLaBase: solo reenviaban a TamanoDeRespaldo. */
trait RetiradoDeRespaldoDeLaBase
{
    /** Un respaldo que pesa menos de esta parte del anterior pide atencion (ver TamanoDeRespaldo). */
    public const FRACCION_MINIMA = TamanoDeRespaldo::FRACCION_MINIMA;   // @deprecated Desde 2026-12-23: usar TamanoDeRespaldo.

    /**
     * Un tamaño legible.
     *
     * @deprecated Desde 2026-12-23: solo reenvia a TamanoDeRespaldo::legible(); el comando ya la llama directo.
     */
    public static function tamanio(int $bytes): string
    {
        return TamanoDeRespaldo::legible($bytes);
    }
}
