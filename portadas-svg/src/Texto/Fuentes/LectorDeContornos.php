<?php

declare(strict_types=1);

namespace PortadasSvg\Texto\Fuentes;

use PortadasSvg\Apoyo\ArchivoJson;

/** Lee los archivos de contornos extra: letras sueltas (`.json`), paquetes (`.json.gz`) y palabras compuestas (`.formas.json`). */
final class LectorDeContornos
{
    /**
     * Las letras de un `.json`: código => [avance, trazado].
     *
     * @return array<int, array{int, string}>
     */
    public static function letras(string $archivo): array
    {
        $datos = ArchivoJson::leer($archivo, 4);
        if ($datos === null) {
            throw new \RuntimeException("$archivo no es un JSON de letras. Se genera con herramientas/glifos-extra.py.");
        }

        return self::validas($datos);
    }

    /**
     * Las letras de un paquete `.json.gz` (japonés, coreano o chino).
     *
     * @return array<int, array{int, string}>
     */
    public static function paquete(string $archivo): array
    {
        $datos = ArchivoJson::leer($archivo, 4, true);
        if ($datos === null) {
            throw new \RuntimeException("$archivo no es un paquete de letras. Se genera con herramientas/paquete-cjk.py.");
        }

        return self::validas($datos);
    }

    /**
     * Las palabras de un `.formas.json`: palabra => [avance, derecha_a_izquierda, letras (x, y, trazado)].
     *
     * @return array<string, array{int, bool, list<array{int, int, string}>}>
     */
    public static function palabras(string $archivo): array
    {
        $datos = ArchivoJson::leer($archivo, 6);
        if ($datos === null) {
            throw new \RuntimeException("$archivo no es un JSON de palabras. Se genera con herramientas/glifos-extra.py --formas.");
        }
        $palabras = [];
        foreach ($datos as $palabra => $forma) {
            if (!is_array($forma) || !is_int($forma[0] ?? null) || !is_array($forma[2] ?? null)) {
                throw new \RuntimeException("$archivo: la palabra «{$palabra}» no tiene el formato [avance, derecha_a_izquierda, letras].");
            }
            $letras = [];
            foreach ($forma[2] as $letra) {
                if (!is_array($letra) || !is_int($letra[0] ?? null) || !is_int($letra[1] ?? null) || !is_string($letra[2] ?? null)) {
                    throw new \RuntimeException("$archivo: una letra de «{$palabra}» no es [x, y, trazado].");
                }
                $letras[] = [$letra[0], $letra[1], $letra[2]];
            }
            $palabras[(string) $palabra] = [$forma[0], (bool) ($forma[1] ?? false), $letras];
        }

        return $palabras;
    }

    /**
     * Se queda con las entradas que son [avance, trazado].
     *
     * @param array<mixed> $datos
     * @return array<int, array{int, string}>
     */
    private static function validas(array $datos): array
    {
        $letras = [];
        foreach ($datos as $codigo => $letra) {
            if (is_array($letra) && is_int($letra[0] ?? null) && is_string($letra[1] ?? null)) {
                $letras[(int) $codigo] = [$letra[0], $letra[1]];
            }
        }

        return $letras;
    }
}
