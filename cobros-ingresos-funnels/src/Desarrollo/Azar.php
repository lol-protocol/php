<?php

declare(strict_types=1);

namespace App\Desarrollo;

use DateTimeImmutable;

/** El azar de los datos de ejemplo: todo sale de mt_rand() para que mt_srand() lo haga repetible. */
final class Azar
{
    public static function diasAleatorios(DateTimeImmutable $desde, int $maxDias): DateTimeImmutable
    {
        return $desde->modify('+' . mt_rand(0, max(0, $maxDias)) . ' days');
    }

    /** @param array<string,float> $pesos */
    public static function eleccionPonderada(array $pesos): string
    {
        $total = array_sum($pesos);
        $r = mt_rand() / mt_getrandmax() * $total;
        $acum = 0.0;
        foreach ($pesos as $clave => $peso) {
            $acum += $peso;
            if ($r <= $acum) {
                return $clave;
            }
        }
        return (string) array_key_last($pesos);   // $pesos nunca viene vacio
    }
}
