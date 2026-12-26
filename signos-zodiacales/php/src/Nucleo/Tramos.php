<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use DateTimeInterface;

/** Cómo se parte un signo en tramos (decanatos y los 72 espíritus) con un año de 365 días: el 29/02 cuenta como el 28/02. Uso interno: la API es Zodiaco. */
final class Tramos
{
    /**
     * Parte un signo en tramos de los largos que dé $largos(días del signo): [[mes, día] desde, [mes, día] hasta].
     *
     * @param array<string, mixed> $signo
     * @param callable(int): list<int> $largos
     * @return list<array{0: array{0: int, 1: int}, 1: array{0: int, 1: int}}>
     */
    public static function tramosDelSigno(array $signo, string $sistema, callable $largos): array
    {
        $inicio = Calendario::diaDelAnio($signo[$sistema]['desde']);
        $dias = Calendario::modulo(Calendario::diaDelAnio($signo[$sistema]['hasta']) - $inicio, 365) + 1;
        $tramos = [];
        $acumulado = 0;
        foreach ($largos($dias) as $n) {
            $tramos[] = [Calendario::mesDiaDelDia($inicio + $acumulado), Calendario::mesDiaDelDia($inicio + $acumulado + $n - 1)];
            $acumulado += $n;
        }
        return $tramos;
    }

    /**
     * La posición (desde 0) del tramo que contiene el día de $fecha; el 29/02 cuenta como el 28/02.
     *
     * @param list<array{0: array{0: int, 1: int}, 1: array{0: int, 1: int}}> $tramos
     */
    public static function tramoQueContiene(DateTimeInterface $fecha, array $tramos): int
    {
        $clave = Calendario::mesDiaDelDia(Calendario::diaDelAnio(Calendario::mesDia($fecha)));
        $candidatos = [];
        foreach ($tramos as $k => [$desde, $hasta]) {
            $candidatos[] = [$desde, $hasta, $k];
        }
        return Calendario::elQueCubre($clave, $candidatos, 'ningún tramo del signo');
    }

    /** @return list<int> Los días de los seis tramos (ángeles y demonios) de un signo de $dias días: los primeros se llevan el sobrante. */
    public static function largosDeEspiritus(int $dias): array
    {
        $sobra = $dias % 6;
        return array_merge(array_fill(0, $sobra, intdiv($dias, 6) + 1), array_fill(0, 6 - $sobra, intdiv($dias, 6)));
    }

    /** @return list<int> Los días de los tres decanatos de un signo de $dias días: 10, 10 y los que queden (de 9 a 12). */
    public static function largosDeDecanatos(int $dias): array
    {
        return [10, 10, $dias - 20];
    }
}
