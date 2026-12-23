<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use InvalidArgumentException;

/** La afinidad tradicional entre dos signos del mismo zodiaco. Uso interno: la API es Zodiaco. */
final class Compatibilidad
{
    private const COMPLEMENTARIOS = [['fuego', 'aire'], ['tierra', 'agua']];

    /**
     * Ver Zodiaco::compatibilidad().
     *
     * @return array{relaciones: list<string>, afinidad: string}
     */
    public static function compatibilidad(string $idA, string $idB): array
    {
        $porId = [];
        foreach (Datos::cargarDatos()['signos'] as $signo) {
            $porId[$signo['id']] = $signo;
        }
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
        $delTipo = array_keys(array_filter($porId, fn (array $s): bool => $s['tipo'] === $a['tipo']));
        $i = (int) array_search($idA, $delTipo, true);
        $j = (int) array_search($idB, $delTipo, true);
        $distancia = min(Calendario::modulo($i - $j, 12), Calendario::modulo($j - $i, 12));
        $relaciones = $distancia === 0 ? ['mismo_signo'] : [];
        if ($a['tipo'] === 'occidental') {
            [$relaciones, $afinidad] = self::occidental($relaciones, $a['elemento'], $b['elemento'], $distancia);
        } else {
            [$relaciones, $afinidad] = self::chino($relaciones, $i, $j, $distancia);
        }
        return ['relaciones' => $relaciones, 'afinidad' => $afinidad];
    }

    /**
     * Las relaciones del zodiaco occidental: elementos y aspectos (oposición a 6 signos, cuadratura a 3).
     *
     * @param list<string> $relaciones las que ya hay
     * @return array{list<string>, string} las relaciones y la afinidad
     */
    private static function occidental(array $relaciones, string $elementoA, string $elementoB, int $distancia): array
    {
        if ($elementoA === $elementoB) {
            $relaciones[] = 'mismo_elemento';
        }
        if (self::sonComplementarios($elementoA, $elementoB)) {
            $relaciones[] = 'elementos_complementarios';
        }
        if ($distancia === 6) {
            $relaciones[] = 'opuestos';
        }
        if ($distancia === 3) {
            $relaciones[] = 'cuadratura';
        }
        $afinidad = match (true) {
            in_array('opuestos', $relaciones, true) => 'media',
            in_array('cuadratura', $relaciones, true) => 'baja',
            (bool) array_intersect(['mismo_elemento', 'elementos_complementarios'], $relaciones) => 'alta',
            default => 'neutra',
        };
        return [$relaciones, $afinidad];
    }

    /**
     * Las relaciones del zodiaco chino: trinos, amigos secretos y choque, según la posición $i y $j en el ciclo.
     *
     * @param list<string> $relaciones las que ya hay
     * @return array{list<string>, string} las relaciones y la afinidad
     */
    private static function chino(array $relaciones, int $i, int $j, int $distancia): array
    {
        if ($i % 4 === $j % 4) {
            $relaciones[] = 'trino';
        }
        if (($i + $j) % 12 === 1) {
            $relaciones[] = 'amigos_secretos';
        }
        if ($distancia === 6) {
            $relaciones[] = 'choque';
        }
        $afinidad = match (true) {
            in_array('choque', $relaciones, true) => 'baja',
            (bool) array_intersect(['trino', 'amigos_secretos'], $relaciones) => 'alta',
            default => 'neutra',
        };
        return [$relaciones, $afinidad];
    }

    /** Fuego con aire y tierra con agua: dos elementos distintos de un mismo par. */
    private static function sonComplementarios(string $a, string $b): bool
    {
        if ($a === $b) {
            return false;
        }
        foreach (self::COMPLEMENTARIOS as $par) {
            if (in_array($a, $par, true) && in_array($b, $par, true)) {
                return true;
            }
        }
        return false;
    }
}
