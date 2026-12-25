<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use InvalidArgumentException;

/** La afinidad tradicional entre dos signos del mismo zodiaco. Uso interno: la API es Zodiaco. */
final class Compatibilidad
{
    /** Cada par, en orden alfabético: así lo busca sonComplementarios(). */
    private const COMPLEMENTARIOS = [['aire', 'fuego'], ['agua', 'tierra']];

    /**
     * Ver Zodiaco::compatibilidad().
     *
     * @return array{relaciones: list<string>, afinidad: string}
     */
    public static function compatibilidad(string $idA, string $idB): array
    {
        $porId = array_column(Datos::cargarDatos()['signos'], null, 'id');
        foreach ([$idA, $idB] as $id) {
            if (!isset($porId[$id])) {
                throw new InvalidArgumentException("signo desconocido: '$id'");
            }
        }
        $a = $porId[$idA];
        $b = $porId[$idB];
        if ($a['tipo'] !== $b['tipo']) {
            throw new InvalidArgumentException('solo se comparan signos del mismo zodiaco (occidental con occidental, chino con chino)');
        }
        $i = Signos::exigirPosicion($a['tipo'], $idA);
        $j = Signos::exigirPosicion($a['tipo'], $idB);
        $distancia = min(Calendario::modulo($i - $j, 12), Calendario::modulo($j - $i, 12));
        [$relaciones, $afinidad] = $a['tipo'] === 'occidental'
            ? self::occidental($a['elemento'], $b['elemento'], $distancia)
            : self::chino($i, $j, $distancia);
        return ['relaciones' => $relaciones, 'afinidad' => $afinidad];
    }

    /**
     * Las relaciones del zodiaco occidental: elementos y aspectos (oposición a 6 signos, cuadratura a 3).
     *
     * @return array{list<string>, string} las relaciones y la afinidad
     */
    private static function occidental(string $elementoA, string $elementoB, int $distancia): array
    {
        $relaciones = self::queSeCumplen([
            'mismo_signo' => $distancia === 0,
            'mismo_elemento' => $elementoA === $elementoB,
            'elementos_complementarios' => self::sonComplementarios($elementoA, $elementoB),
            'opuestos' => $distancia === 6,
            'cuadratura' => $distancia === 3,
        ]);
        return [$relaciones, match (true) {
            in_array('opuestos', $relaciones, true) => 'media',
            in_array('cuadratura', $relaciones, true) => 'baja',
            array_intersect(['mismo_elemento', 'elementos_complementarios'], $relaciones) !== [] => 'alta',
            default => 'neutra',
        }];
    }

    /**
     * Las relaciones del zodiaco chino: trinos, amigos secretos y choque, según la posición $i y $j en el ciclo.
     *
     * @return array{list<string>, string} las relaciones y la afinidad
     */
    private static function chino(int $i, int $j, int $distancia): array
    {
        $relaciones = self::queSeCumplen([
            'mismo_signo' => $distancia === 0,
            'trino' => $i % 4 === $j % 4,
            'amigos_secretos' => ($i + $j) % 12 === 1,
            'choque' => $distancia === 6,
        ]);
        return [$relaciones, match (true) {
            in_array('choque', $relaciones, true) => 'baja',
            array_intersect(['trino', 'amigos_secretos'], $relaciones) !== [] => 'alta',
            default => 'neutra',
        }];
    }

    /**
     * @param array<string, bool> $relaciones
     * @return list<string> los nombres de las que son verdad, en su orden
     */
    private static function queSeCumplen(array $relaciones): array
    {
        return array_keys(array_filter($relaciones));
    }

    /** Fuego con aire y tierra con agua: dos elementos distintos de un mismo par. */
    private static function sonComplementarios(string $a, string $b): bool
    {
        $par = [$a, $b];
        sort($par);
        return in_array($par, self::COMPLEMENTARIOS, true);
    }
}
