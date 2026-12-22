<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use InvalidArgumentException;

/** Las frases de rasgos y cualidades que se arman con los glosarios de los datos. Uso interno: la API es Zodiaco. */
final class Frases
{
    /** Ver Zodiaco::mayusculaInicial(). */
    public static function mayusculaInicial(string $texto, string $idioma): string
    {
        $primera = mb_substr($texto, 0, 1);
        $primera = $idioma === 'tr' && $primera === 'i' ? 'İ' : mb_strtoupper($primera);
        return $primera . mb_substr($texto, 1);
    }

    /**
     * La frase de rasgos de la entrada de $entradas cuyo $campo vale $clave, en un idioma; $que nombra lo buscado en el error.
     *
     * @param list<array<string, mixed>> $entradas
     * @param list<array<string, array<string, string>>> $glosarios
     * @param array<string, array<string, string>> $terminos
     */
    public static function fraseDe(array $entradas, string $campo, int|string $clave, string $idioma, array $glosarios, array $terminos, string $que): string
    {
        if (!isset($terminos['separador'][$idioma])) {
            throw new InvalidArgumentException("idioma desconocido: '$idioma'");
        }
        foreach ($entradas as $e) {
            if ($e[$campo] === $clave) {
                return self::frase($e['rasgos'] ?? $e['cualidades'], $idioma, $glosarios, $terminos['separador']);
            }
        }
        throw new InvalidArgumentException("$que: no hay ninguno con la clave '$clave'");
    }

    /** @return list<array<string, array<string, string>>> Los glosarios donde se buscan los rasgos: los de los árboles y luego las cualidades de los 72. */
    public static function glosarios(): array
    {
        return [Datos::cargarArboles()['rasgos'], Datos::cargarEspiritus()['cualidades']];
    }

    /**
     * Las claves de un glosario dichas en un idioma y unidas con su separador, con la primera letra en mayúscula.
     *
     * @param list<string> $claves
     * @param list<array<string, array<string, string>>> $glosarios
     * @param array<string, string> $separador
     */
    private static function frase(array $claves, string $idioma, array $glosarios, array $separador): string
    {
        $textos = [];
        foreach ($claves as $c) {
            foreach ($glosarios as $g) {
                if (isset($g[$c])) {
                    $textos[] = $g[$c][$idioma];
                    continue 2;
                }
            }
            throw new InvalidArgumentException("la clave '$c' no está en ningún glosario");
        }
        return self::mayusculaInicial(implode($separador[$idioma], $textos), $idioma);
    }
}
