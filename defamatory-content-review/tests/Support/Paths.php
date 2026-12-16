<?php

namespace Tests\Support;

/** Dónde están la configuración, los datos de prueba y los ejemplos: antes cada prueba armaba su ruta con `__DIR__ . '/../../config'`. */
final class Paths
{
    public static function root(): string
    {
        return dirname(__DIR__, 2);
    }

    public static function config(string $path = ''): string
    {
        return self::root() . '/config' . ($path === '' ? '' : '/' . ltrim($path, '/'));
    }

    public static function fixture(string $name): string
    {
        return self::root() . '/tests/fixtures/' . ltrim($name, '/');
    }
}
