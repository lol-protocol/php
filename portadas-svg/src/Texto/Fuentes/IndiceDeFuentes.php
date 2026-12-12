<?php

declare(strict_types=1);

namespace PortadasSvg\Texto\Fuentes;

use PortadasSvg\Apoyo\Rutas;

/**
 * Qué trozos tiene cada cara de las fuentes del proyecto y qué letras trae cada uno (su `unicode-range`), leído de
 * `datos/tablas/indice-de-fuentes.json`. Cada cara (familia, estilo y peso) está cortada en trozos por alfabeto.
 */
final class IndiceDeFuentes
{
    /** @var array<string, array<string, array<int, list<array{archivo: string, rangos: list<array{int, int}>, texto: string}>>>>|null */
    private static ?array $indice = null;

    /**
     * Los trozos de una cara, en el orden de prioridad del índice.
     *
     * @return list<array{archivo: string, rangos: list<array{int, int}>, texto: string}>
     * @throws \InvalidArgumentException si la cara no está en el índice
     */
    public static function trozosDe(string $familia, string $estilo, int $peso): array
    {
        return self::indice()[$familia][$estilo][$peso]
            ?? throw new \InvalidArgumentException("La familia '$familia' no tiene la cara $estilo $peso en fuentes/woff2/.");
    }

    /**
     * Si alguno de los códigos cae en alguno de los rangos.
     *
     * @param list<array{int, int}> $rangos
     * @param list<int> $codigos
     */
    public static function cubreAlguna(array $rangos, array $codigos): bool
    {
        foreach ($codigos as $codigo) {
            foreach ($rangos as [$desde, $hasta]) {
                if ($codigo >= $desde && $codigo <= $hasta) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @return array<string, array<string, array<int, list<array{archivo: string, rangos: list<array{int, int}>, texto: string}>>>> */
    private static function indice(): array
    {
        if (self::$indice !== null) {
            return self::$indice;
        }
        $contenido = file_get_contents(Rutas::tabla('indice-de-fuentes.json'));
        $datos = $contenido === false ? null : json_decode($contenido, true, 16);
        if (!is_array($datos) || !is_array($datos['caras'] ?? null)) {
            throw new \RuntimeException('datos/tablas/indice-de-fuentes.json no se puede leer o no trae las caras. Se genera con herramientas/preparar-fuentes.py.');
        }

        $indice = [];
        foreach ($datos['caras'] as $familia => $estilos) {
            foreach (is_array($estilos) ? $estilos : [] as $estilo => $pesos) {
                foreach (is_array($pesos) ? $pesos : [] as $peso => $trozos) {
                    foreach (is_array($trozos) ? $trozos : [] as $trozo) {
                        if (!is_array($trozo) || !is_string($trozo['archivo'] ?? null) || !is_string($trozo['rangos'] ?? null)) {
                            throw new \RuntimeException("datos/tablas/indice-de-fuentes.json: un trozo de $familia/$estilo/$peso no tiene archivo y rangos.");
                        }
                        $indice[(string) $familia][(string) $estilo][(int) $peso][] = [
                            'archivo' => $trozo['archivo'],
                            'rangos' => self::rangos($trozo['rangos']),
                            'texto' => $trozo['rangos'],
                        ];
                    }
                }
            }
        }

        return self::$indice = $indice;
    }

    /**
     * Un `unicode-range` de CSS («U+20-7E,U+A0») como lista de pares [desde, hasta].
     *
     * @return list<array{int, int}>
     */
    private static function rangos(string $texto): array
    {
        $rangos = [];
        foreach (explode(',', $texto) as $parte) {
            if (preg_match('/^U\+([0-9A-F]+)(?:-([0-9A-F]+))?$/', trim($parte), $m) !== 1) {
                throw new \RuntimeException("datos/tablas/indice-de-fuentes.json: rango no válido «{$parte}».");
            }
            $desde = (int) hexdec($m[1]);
            $rangos[] = [$desde, isset($m[2]) ? (int) hexdec($m[2]) : $desde];
        }

        return $rangos;
    }
}
