<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

use RuntimeException;

/** El modelo del cálculo: datos/estatico/modelo.json, el mismo que usa JS. Se lee una vez. */
final class Modelo
{
    /** @var array<string, mixed>|null */
    private static ?array $datos = null;

    /** @return array<string, mixed> */
    public static function datos(): array
    {
        if (self::$datos === null) {
            $ruta = __DIR__ . '/../../../datos/estatico/modelo.json';
            $texto = @file_get_contents($ruta);
            if ($texto === false) {
                throw new RuntimeException("no se puede leer $ruta");
            }
            /** @var array<string, mixed> $modelo */
            $modelo = json_decode($texto, true, 512, JSON_THROW_ON_ERROR);
            self::$datos = $modelo;
        }
        return self::$datos;
    }

    /** @return list<string> */
    public static function cuerpos(): array
    {
        return self::datos()['cuerpos'];
    }

    /** @return list<string> */
    public static function signos(): array
    {
        return self::datos()['signos'];
    }

    /** @return list<string> */
    public static function fases(): array
    {
        return self::datos()['fases'];
    }

    public static function version(): string
    {
        return self::datos()['version'];
    }
}
