<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use DateTimeInterface;
use InvalidArgumentException;
use SignosZodiacales\Zodiaco;

/** Numerología: el número del camino de vida y el año personal. La numerología actual se atribuye a Pitágoras, pero es del siglo XX y no tiene respaldo científico. Uso interno: la API es Zodiaco. */
final class Numerologia
{
    /** Ver Zodiaco::reducirNumero(). */
    public static function reducirNumero(int $n, bool $maestros = true): int
    {
        if ($n < 0) {
            throw new InvalidArgumentException("n debe ser un entero mayor o igual que 0, no $n");
        }
        while ($n > 9 && !($maestros && in_array($n, Zodiaco::NUMEROS_MAESTROS, true))) {
            $n = array_sum(array_map('intval', str_split((string) $n)));
        }
        return $n;
    }

    /** Ver Zodiaco::caminoDeVida(). */
    public static function caminoDeVida(DateTimeInterface $fecha): int
    {
        return self::reducirNumero(self::sumaDeDigitos($fecha->format('Y') . $fecha->format('n') . $fecha->format('j')));
    }

    /** Ver Zodiaco::anioPersonal(). */
    public static function anioPersonal(DateTimeInterface $fecha, int $anio): int
    {
        if ($anio < 1) {
            throw new InvalidArgumentException("anio debe ser un entero positivo, no $anio");
        }
        return self::reducirNumero(self::sumaDeDigitos($fecha->format('j') . $fecha->format('n') . $anio), false);
    }

    /** Ver Zodiaco::rasgosDeNumero(). */
    public static function rasgosDeNumero(int $numero, string $idioma): string
    {
        $num = Datos::cargarNumerologia();
        return Frases::fraseDe($num['numeros'], 'numero', $numero, $idioma, Frases::glosarios(), $num['terminos'], 'numerología (son 1–9, 11, 22 y 33)');
    }

    private static function sumaDeDigitos(string $texto): int
    {
        return array_sum(array_map('intval', str_split($texto)));
    }
}
