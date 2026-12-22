<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use DateTimeInterface;
use InvalidArgumentException;
use LogicException;
use SignosZodiacales\Zodiaco;

/** Los árboles: el calendario celta, el horóscopo de los árboles y los de los 27 nakshatras. Los dos primeros no son antiguos (ver el README). Uso interno: la API es Zodiaco. */
final class Arboles
{
    /**
     * Ver Zodiaco::arbolCelta().
     *
     * @return array{mes: array<string, mixed>, arbol: array<string, mixed>}|null
     */
    public static function arbolCelta(DateTimeInterface $fecha): ?array
    {
        $clave = [(int) $fecha->format('n'), (int) $fecha->format('j')];
        $celta = Datos::cargarArboles()['calendario_celta'];
        if ($clave === $celta['dia_sin_arbol']) {
            return null;
        }
        foreach ($celta['meses'] as $mes) {
            if (Calendario::enRango($clave, $mes['desde'], $mes['hasta'])) {
                return ['mes' => $mes, 'arbol' => self::arbol($mes['arbol'])];
            }
        }
        throw new LogicException(sprintf('ningún mes celta cubre el %02d/%02d', $clave[1], $clave[0]));
    }

    /**
     * Ver Zodiaco::arbolDeFecha().
     *
     * @return array{arbol: array<string, mixed>, tramo: array<int, array<int, int>>, rasgos: list<string>}
     */
    public static function arbolDeFecha(DateTimeInterface $fecha): array
    {
        $clave = [(int) $fecha->format('n'), (int) $fecha->format('j')];
        foreach (Datos::cargarArboles()['horoscopo'] as $entrada) {
            foreach ($entrada['tramos'] as [$desde, $hasta]) {
                if (Calendario::enRango($clave, $desde, $hasta)) {
                    return ['arbol' => self::arbol($entrada['arbol']), 'tramo' => [$desde, $hasta], 'rasgos' => $entrada['rasgos']];
                }
            }
        }
        throw new LogicException(sprintf('ningún árbol cubre el %02d/%02d', $clave[1], $clave[0]));
    }

    /** Ver Zodiaco::rasgosDe(). */
    public static function rasgosDe(string $sistema, string $clave, string $idioma): string
    {
        if (!in_array($sistema, Zodiaco::SISTEMAS_DE_ARBOLES, true)) {
            throw new InvalidArgumentException("sistema debe ser uno de celta, horoscopo, nakshatra, no '$sistema'");
        }
        $arb = Datos::cargarArboles();
        $entradas = match ($sistema) {
            'celta' => $arb['calendario_celta']['meses'],
            'horoscopo' => $arb['horoscopo'],
            default => $arb['nakshatras'],
        };
        return Frases::fraseDe($entradas, $sistema === 'horoscopo' ? 'arbol' : 'id', $clave, $idioma, Frases::glosarios(), $arb['terminos'], $sistema);
    }

    /** @return array<string, mixed> */
    private static function arbol(string $id): array
    {
        return ['id' => $id] + Datos::cargarArboles()['arboles'][$id];
    }
}
