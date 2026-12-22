<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use DateTimeImmutable;
use DateTimeInterface;
use LogicException;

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
        $clave = Calendario::mesDiaDelDia(Calendario::diaDelAnio([(int) $fecha->format('n'), (int) $fecha->format('j')]));
        foreach ($tramos as $k => [$desde, $hasta]) {
            if (Calendario::enRango($clave, $desde, $hasta)) {
                return $k;
            }
        }
        throw new LogicException('la fecha no cae en ninguno de los tramos de su signo');
    }

    /** @return list<int> Los días de cada uno de los seis tramos de un signo de $dias días: los primeros se llevan el sobrante. */
    public static function largosDeTramos(int $dias): array
    {
        $sobra = $dias % 6;
        return array_merge(array_fill(0, $sobra, intdiv($dias, 6) + 1), array_fill(0, 6 - $sobra, intdiv($dias, 6)));
    }

    /** @return list<int> Los días de los tres decanatos de un signo de $dias días: 10, 10 y los que queden (de 9 a 12). */
    public static function largosDeDecanatos(int $dias): array
    {
        return [10, 10, $dias - 20];
    }

    /** @deprecated desde 1.3.1: los tramos ya no se calculan con fechas reales; se conserva como referencia. */
    private static function diasEntre(DateTimeImmutable $desde, DateTimeImmutable $hasta): int
    {
        return intdiv($hasta->getTimestamp() - $desde->getTimestamp(), 86400);
    }

    /**
     * @deprecated desde 1.3.1: los tramos ya no se calculan con fechas reales (dependían del año bisiesto); se conserva
     * como referencia. La fecha en que empezó el tramo del signo que contiene a $fecha.
     */
    private static function inicioDelSigno(DateTimeImmutable $fecha, array $signo, string $sistema): DateTimeImmutable
    {
        [$mes, $dia] = $signo[$sistema]['desde'];
        $inicio = Calendario::fecha((int) $fecha->format('Y'), $mes, $dia);
        return $inicio <= $fecha ? $inicio : Calendario::fecha((int) $fecha->format('Y') - 1, $mes, $dia);
    }

    /**
     * @deprecated desde 1.3.1: los tramos ya no se calculan con fechas reales; se conserva como referencia.
     *
     * @param array<string, mixed> $signo
     */
    private static function finDelSigno(DateTimeImmutable $inicio, array $signo): DateTimeImmutable
    {
        [$mes, $dia] = $signo['tropical']['hasta'];
        $anio = (int) $inicio->format('Y');
        $fin = Calendario::fecha($anio, $mes, $dia);
        return $fin >= $inicio ? $fin : Calendario::fecha($anio + 1, $mes, $dia);
    }

    /**
     * @deprecated desde 1.3.1: los tramos ya no se calculan con fechas reales; se conserva como referencia. Los seis
     * tramos del signo que empieza en $inicio, como [desde, hasta].
     *
     * @param array<string, mixed> $signo
     * @return list<array{0: DateTimeImmutable, 1: DateTimeImmutable}>
     */
    private static function tramosDesde(DateTimeImmutable $inicio, array $signo): array
    {
        $tramos = [];
        $desde = $inicio;
        foreach (self::largosDeTramos(self::diasEntre($inicio, self::finDelSigno($inicio, $signo)) + 1) as $dias) {
            $hasta = $desde->modify('+' . ($dias - 1) . ' days');
            $tramos[] = [$desde, $hasta];
            $desde = $hasta->modify('+1 day');
        }
        return $tramos;
    }

    /**
     * @deprecated desde 1.3.1: se conserva como referencia; los tramos usan mesDiaDelDia().
     *
     * @return array{0: int, 1: int}
     */
    private static function mesDia(DateTimeImmutable $fecha): array
    {
        return [(int) $fecha->format('n'), (int) $fecha->format('j')];
    }
}
