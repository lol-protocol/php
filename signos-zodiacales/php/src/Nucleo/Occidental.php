<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use DateTimeInterface;
use InvalidArgumentException;
use LogicException;
use SignosZodiacales\Zodiaco;

/** El signo occidental de una fecha (tropical o sideral), las cúspides y los decanatos. Uso interno: la API es Zodiaco. */
final class Occidental
{
    /**
     * Ver Zodiaco::signoOccidental().
     *
     * @return array<string, mixed>
     */
    public static function signoOccidental(DateTimeInterface $fecha, string $sistema = 'tropical'): array
    {
        self::sistemaValido($sistema);
        $clave = [(int) $fecha->format('n'), (int) $fecha->format('j')];
        foreach (Datos::cargarDatos()['signos'] as $signo) {
            if ($signo['tipo'] === 'occidental' && Calendario::enRango($clave, $signo[$sistema]['desde'], $signo[$sistema]['hasta'])) {
                return $signo;
            }
        }
        throw new LogicException(sprintf('ningún signo %s cubre el %02d/%02d', $sistema, $clave[1], $clave[0]));
    }

    /**
     * Ver Zodiaco::cuspide().
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}|null
     */
    public static function cuspide(DateTimeInterface $fecha, string $sistema = 'tropical', int $margen = 1): ?array
    {
        if ($margen < 0) {
            throw new InvalidArgumentException("margen debe ser un entero mayor o igual que 0, no $margen");
        }
        $dia = Calendario::dia($fecha);
        $propio = self::signoOccidental($dia, $sistema);
        for ($d = 1; $d <= $margen; $d++) {
            $antes = self::signoOccidental($dia->modify("-$d days"), $sistema);
            if ($antes['id'] !== $propio['id']) {
                return [$antes, $propio];
            }
            $despues = self::signoOccidental($dia->modify("+$d days"), $sistema);
            if ($despues['id'] !== $propio['id']) {
                return [$propio, $despues];
            }
        }
        return null;
    }

    /** Ver Zodiaco::esCuspide(). */
    public static function esCuspide(DateTimeInterface $fecha, string $sistema = 'tropical', int $margen = 1): bool
    {
        return self::cuspide($fecha, $sistema, $margen) !== null;
    }

    /**
     * Ver Zodiaco::decanato().
     *
     * @return array{signo: array<string, mixed>, numero: int, regente: string, signo_regente: array<string, mixed>}
     */
    public static function decanato(DateTimeInterface $fecha, string $sistema = 'tropical'): array
    {
        $signo = self::signoOccidental($fecha, $sistema);
        $numero = Tramos::tramoQueContiene($fecha, Tramos::tramosDelSigno($signo, $sistema, Tramos::largosDeDecanatos(...))) + 1;
        $occidentales = Signos::occidentales();
        $indice = (int) array_search($signo['id'], array_column($occidentales, 'id'), true);
        return [
            'signo' => $signo,
            'numero' => $numero,
            'regente' => self::regentesDeDecanatos($signo['id'])[$numero - 1],
            'signo_regente' => $occidentales[($indice + 4 * ($numero - 1)) % 12],
        ];
    }

    /** @return list<string> Los astros regentes de los tres decanatos de un signo, en el orden caldeo. */
    public static function regentesDeDecanatos(string $idSigno): array
    {
        $indice = array_search($idSigno, array_column(Signos::occidentales(), 'id'), true);
        if ($indice === false) {
            throw new InvalidArgumentException("signo occidental desconocido: '$idSigno'");
        }
        return array_map(fn (int $n): string => Zodiaco::ORDEN_CALDEO[($indice * 3 + $n) % 7], [0, 1, 2]);
    }

    /**
     * Ver Zodiaco::tramosDeDecanatos().
     *
     * @param array<string, mixed> $signo
     * @return list<array{0: array{0: int, 1: int}, 1: array{0: int, 1: int}}>
     */
    public static function tramosDeDecanatos(array $signo, string $sistema = 'tropical', ?int $anio = null): array
    {
        self::sistemaValido($sistema);
        return Tramos::tramosDelSigno($signo, $sistema, Tramos::largosDeDecanatos(...));
    }

    private static function sistemaValido(string $sistema): void
    {
        if (!in_array($sistema, Zodiaco::SISTEMAS, true)) {
            throw new InvalidArgumentException('sistema debe ser uno de ' . implode(', ', Zodiaco::SISTEMAS) . ", no '$sistema'");
        }
    }
}
