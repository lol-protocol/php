<?php

declare(strict_types=1);

namespace App\Dominio;

/**
 * Los chequeos de los textos libres de los formularios. Las columnas son
 * TEXT, asi que sin tope cabia cualquier cosa: un nombre o una ciudad de
 * 100.000 caracteres se guardaban sin queja. De ahi los largos maximos.
 */
final class ValidacionDeTextos
{
    public const MAX_NOMBRE = 120;
    public const MAX_EMAIL = 254;
    public const MAX_CIUDAD = 100;
    public const MAX_IDIOMA = 40;
    public const MAX_CONCEPTO = 200;

    /**
     * El mensaje del primer texto que se pasa de su largo maximo, o null si todos
     * entran. Cada campo es [etiqueta con articulo ("El nombre"), valor, maximo];
     * se cuentan caracteres, no bytes.
     * @param list<array{string, string, int}> $campos
     */
    public static function primerTextoLargo(array $campos): ?string
    {
        foreach ($campos as [$etiqueta, $valor, $maximo]) {
            if (mb_strlen($valor) > $maximo) {
                return "{$etiqueta} no puede superar los {$maximo} caracteres.";
            }
        }

        return null;
    }

    /** El formato del email: el <input type="email"> solo lo revisa el navegador. */
    public static function emailEsValido(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
}
