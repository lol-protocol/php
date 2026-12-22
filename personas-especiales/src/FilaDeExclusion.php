<?php

declare(strict_types=1);

namespace PersonasEspeciales;

use DateTimeImmutable;

/**
 * Una solicitud como la guarda la tabla `exclusion` y al revés: las columnas, lo que una transición cambia, los valores
 * de cada solicitud y cómo se arma una a partir de una fila. De aquí sale el SQL del RegistroPdo.
 *
 * @internal
 */
final class FilaDeExclusion
{
    /** Las columnas de `exclusion`: de aquí salen el SELECT, el INSERT y los valores de cada solicitud. */
    public const COLUMNAS = ['id', 'persona_id', 'solicitante', 'motivo', 'prueba', 'razon', 'estado', 'creada_en', 'cambiada_en'];

    /**
     * Lo único que una transición cambia (es lo que Exclusion::conLoQueCambiaDe() copia): el estado, la
     * prueba o la razón, y cuándo. La persona, quién pide, el motivo y la fecha de alta no se tocan nunca.
     */
    public const CAMBIABLES = ['prueba', 'razon', 'estado', 'cambiada_en'];

    public static function columnas(): string
    {
        return implode(', ', self::COLUMNAS);
    }

    /**
     * La solicitud como la guarda la tabla: columna => valor.
     *
     * @return array<string, string|int|null>
     */
    public static function valores(Exclusion $exclusion): array
    {
        return [
            'id' => $exclusion->id(),
            'persona_id' => $exclusion->personaId(),
            'solicitante' => $exclusion->solicitante()->value,
            'motivo' => $exclusion->motivo()->value,
            'prueba' => $exclusion->prueba(),
            'razon' => $exclusion->razon()?->value,
            'estado' => $exclusion->estado()->value,
            'creada_en' => $exclusion->creadaEn()->format(DATE_ATOM),
            'cambiada_en' => $exclusion->cambiadaEn()->format(DATE_ATOM),
        ];
    }

    /** @param array<array-key, mixed> $fila */
    public static function hidratar(array $fila): Exclusion
    {
        return Exclusion::desde(
            Fila::texto($fila, 'id'),
            Fila::entero($fila, 'persona_id'),
            Fila::texto($fila, 'solicitante'),
            Fila::texto($fila, 'motivo'),
            Fila::textoONulo($fila, 'prueba'),
            Fila::texto($fila, 'estado'),
            new DateTimeImmutable(Fila::texto($fila, 'creada_en')),
            new DateTimeImmutable(Fila::texto($fila, 'cambiada_en')),
            Fila::textoONulo($fila, 'razon'),
        );
    }
}
