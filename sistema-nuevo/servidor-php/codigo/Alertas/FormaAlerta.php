<?php

declare(strict_types=1);

namespace SistemaNuevo\Alertas;

/** La forma que comparten las dos alertas: cuántos eventos hay en total y de cuántos usuarios, y el top de usuarios. */
final class FormaAlerta
{
    /** Cuántos usuarios distintos trae el top de cada alerta. */
    public const LIMITE_USUARIOS = 15;

    /**
     * Cada fila trae primero lo común (usuario, cantidad de eventos y última vez) y después lo propio de esa alerta ($detalle).
     *
     * @param array{total:int, usuarios:int} $resumen
     * @param array<int,array<string,mixed>> $filas id, nombre, cantidad y last_seen, más lo que lea $detalle
     * @param callable(array<string,mixed>): array<string,mixed> $detalle
     * @return array{total_events: int, total_users_affected: int, top: list<array<string,mixed>>}
     */
    public static function armar(array $resumen, array $filas, callable $detalle): array
    {
        return [
            'total_events' => $resumen['total'],
            'total_users_affected' => $resumen['usuarios'],
            'top' => array_values(array_map(
                fn (array $f) => [
                    'user_id' => $f['id'], 'user_name' => $f['nombre'], 'event_count' => (int) $f['cantidad'], 'last_seen' => $f['last_seen'],
                ] + $detalle($f),
                $filas
            )),
        ];
    }
}
