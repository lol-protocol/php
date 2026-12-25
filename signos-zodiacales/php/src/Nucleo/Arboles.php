<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use DateTimeInterface;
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
        $clave = Calendario::mesDia($fecha);
        $celta = Datos::cargarArboles()['calendario_celta'];
        if ($clave === $celta['dia_sin_arbol']) {
            return null;
        }
        $rangos = array_map(fn (array $m): array => [$m['desde'], $m['hasta'], $m], $celta['meses']);
        $mes = Calendario::elQueCubre($clave, $rangos, 'ningún mes celta');
        return ['mes' => $mes, 'arbol' => self::arbol($mes['arbol'])];
    }

    /**
     * Ver Zodiaco::arbolDeFecha().
     *
     * @return array{arbol: array<string, mixed>, tramo: array<int, array<int, int>>, rasgos: list<string>}
     */
    public static function arbolDeFecha(DateTimeInterface $fecha): array
    {
        $tramos = [];
        foreach (Datos::cargarArboles()['horoscopo'] as $entrada) {
            foreach ($entrada['tramos'] as $tramo) {
                $tramos[] = [$tramo[0], $tramo[1], [$entrada, $tramo]];
            }
        }
        [$entrada, $tramo] = Calendario::elQueCubre(Calendario::mesDia($fecha), $tramos, 'ningún árbol');
        return ['arbol' => self::arbol($entrada['arbol']), 'tramo' => $tramo, 'rasgos' => $entrada['rasgos']];
    }

    /** Ver Zodiaco::rasgosDe(). */
    public static function rasgosDe(string $sistema, string $clave, string $idioma): string
    {
        Validacion::exigirUnoDe('sistema', $sistema, Zodiaco::SISTEMAS_DE_ARBOLES);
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
