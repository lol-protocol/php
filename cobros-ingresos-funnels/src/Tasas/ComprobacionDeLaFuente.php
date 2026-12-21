<?php

declare(strict_types=1);

namespace App\Tasas;

use DateTimeImmutable;

/** Que la fuente de tasas alcance para fiarse de ella, antes de escribir nada (ver ActualizadorDeTasas). */
final class ComprobacionDeLaFuente
{
    /** Que parte de las monedas del catalogo (sin USD) tiene que traer la fuente para fiarse de ella. */
    public const COBERTURA_MINIMA = 0.5;

    /** Cuantos dias de viejos pueden ser los datos de la fuente. */
    public const DIAS_MAXIMOS_DE_LA_FUENTE = 7;

    /**
     * Que la fuente alcance para fiarse de ella: cobertura del catalogo y datos de menos de una semana.
     *
     * @param array<string, string> $unidadesPorUsd
     * @param list<string> $catalogo las monedas del catalogo, sin USD
     * @return DateTimeImmutable la cotizacion de la fuente (nunca en el futuro)
     * @throws TasasInvalidas
     */
    public static function comprobar(RespuestaDeTasas $respuesta, array $unidadesPorUsd, array $catalogo, DateTimeImmutable $ahora): DateTimeImmutable
    {
        $presentes = count(array_filter($catalogo, static fn (string $codigo): bool => isset($unidadesPorUsd[$codigo])));
        if ($presentes < self::COBERTURA_MINIMA * count($catalogo)) {
            throw new TasasInvalidas(sprintf(
                'La fuente solo trae %d de las %d monedas del catálogo: no alcanza para fiarse de ella. No se actualizó nada.',
                $presentes,
                count($catalogo)
            ));
        }

        $cuando = $respuesta->fecha ?? $ahora;
        if ($cuando < $ahora->modify('-' . self::DIAS_MAXIMOS_DE_LA_FUENTE . ' days')) {
            throw new TasasInvalidas(sprintf(
                'Los datos de la fuente son del %s: hace más de %d días que no se actualizan. No se actualizó nada.',
                $cuando->format('Y-m-d'),
                self::DIAS_MAXIMOS_DE_LA_FUENTE
            ));
        }
        return min($cuando, $ahora);
    }
}
