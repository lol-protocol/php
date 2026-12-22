<?php

declare(strict_types=1);

namespace PersonasEspeciales;

use InvalidArgumentException;

/**
 * Lo que Exclusion exige de lo que entra: ids, textos, valores de las listas cerradas y que cada estado lleve lo que le
 * corresponde. Mismas reglas que los CHECK de la base (ver EsquemaDelSitioTest).
 *
 * @internal
 */
final class Reglas
{
    /**
     * El caso de una lista cerrada que guarda $valor. El mensaje no repite el valor: lo que ya estuviera guardado como
     * texto libre no se copia a un log.
     *
     * @template T of \BackedEnum
     * @param class-string<T> $lista
     * @return T
     */
    public static function deLaLista(string $lista, string $valor, string $que): \BackedEnum
    {
        return $lista::tryFrom($valor)
            ?? throw new InvalidArgumentException("{$que} desconocido: no está en la lista cerrada.");
    }

    /** El id de la solicitud: de una línea, sin caracteres de control. */
    public static function identificador(string $valor, string $campo): string
    {
        return Texto::limpio($valor, $campo, Exclusion::ID_MAX);
    }

    /** El id de la persona: un entero positivo, como el BIGINT de la base y el de personas.id de url-routing/. */
    public static function persona(int $valor): int
    {
        if ($valor < 1) {
            throw new InvalidArgumentException('El id de la persona debe ser un entero positivo.');
        }

        return $valor;
    }

    /** La prueba: un texto libre corto, que puede tener varias líneas. */
    public static function prueba(string $valor, string $campo): string
    {
        return Texto::limpio($valor, $campo, Exclusion::PRUEBA_MAX, true);
    }

    /** Lo mismo que exige el CHECK `exclusion_estado_coherente` de la base: cada estado, lo que le corresponde. */
    public static function coherente(Estado $estado, ?string $prueba, ?RazonRechazo $razon): void
    {
        match ($estado) {
            Estado::Pendiente => ($prueba === null && $razon === null)
                || throw new InvalidArgumentException('Una solicitud pendiente no lleva prueba ni razón.'),
            Estado::Activa, Estado::Revocada => ($prueba !== null && $razon === null)
                || throw new InvalidArgumentException('Una exclusión activa o revocada lleva la prueba de quien pide, y no una razón de rechazo.'),
            Estado::Rechazada => ($prueba === null && $razon !== null)
                || throw new InvalidArgumentException('Una solicitud rechazada lleva la razón del rechazo, y no una prueba.'),
        };
    }
}
