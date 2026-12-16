<?php

declare(strict_types=1);

namespace PortadasSvg\Texto\Fuentes;

use PortadasSvg\Apoyo\Rutas;

/**
 * Las fuentes libres (licencia OFL, ver fuentes/licencias/) que se incrustan en cada SVG, para que el texto se vea igual en
 * cualquier máquina sin tenerlas instaladas. Van como @font-face con los datos en base64 dentro de un bloque de estilo
 * del propio SVG: no hay HTML ni JS. Una pieza incrusta solo los trozos que los textos que dibuja necesitan: un texto en
 * español lleva dos trozos de cada cara, no la fuente entera.
 */
final class FuentesIncrustadas
{
    /** Familia => nombre en CSS y pila de respaldo, por si falla la fuente incrustada. */
    private const FAMILIAS = [
        'serif' => ['nombre' => 'Source Serif 4', 'respaldo' => "Georgia, 'Times New Roman', serif"],
        'sans' => ['nombre' => 'Inter', 'respaldo' => "'Helvetica Neue', Helvetica, Arial, sans-serif"],
    ];

    /** @var array<string, string> */
    private static array $base64 = [];

    /** Valor de `font-family`: la fuente incrustada y, por si falla, otras parecidas. */
    public static function pila(string $familia): string
    {
        $datos = self::familia($familia);

        return "'" . $datos['nombre'] . "', " . $datos['respaldo'];
    }

    /**
     * Bloque `<style>` con los @font-face que hacen falta, o nada si no se usa ninguno. Cada elemento es una
     * cara con el texto que se escribe con ella.
     *
     * @param array<string, array{familia: string, estilo: string, peso: int, texto: string}> $caras por cualquier clave
     */
    public static function estilo(array $caras): string
    {
        $reglas = [];
        foreach ($caras as $cara) {
            $nombre = self::familia($cara['familia'])['nombre'];
            $codigos = array_values(array_map(static fn (string $letra): int => mb_ord($letra), array_unique(mb_str_split($cara['texto']))));
            foreach (IndiceDeFuentes::trozosDe($cara['familia'], $cara['estilo'], $cara['peso']) as $trozo) {
                if (!IndiceDeFuentes::cubreAlguna($trozo['rangos'], $codigos)) {
                    continue;
                }
                $reglas["{$cara['familia']}/{$cara['estilo']}/{$cara['peso']}/{$trozo['archivo']}"] = sprintf(
                    "@font-face{font-family:'%s';font-style:%s;font-weight:%d;src:url(data:font/woff2;base64,%s) format('woff2');unicode-range:%s}",
                    $nombre,
                    $cara['estilo'],
                    $cara['peso'],
                    self::base64($trozo['archivo']),
                    $trozo['texto'],
                );
            }
        }
        ksort($reglas);

        return $reglas === [] ? '' : "<style>\n" . implode("\n", $reglas) . "\n</style>\n";
    }

    /** @return array{nombre: string, respaldo: string} */
    private static function familia(string $familia): array
    {
        return self::FAMILIAS[$familia] ?? throw new \InvalidArgumentException("Familia de fuente desconocida: '$familia'.");
    }

    private static function base64(string $archivo): string
    {
        if (!isset(self::$base64[$archivo])) {
            $contenido = file_get_contents(Rutas::fuente($archivo));
            if ($contenido === false) {
                throw new \RuntimeException("No se pudo leer fuentes/woff2/$archivo.");
            }
            self::$base64[$archivo] = base64_encode($contenido);
        }

        return self::$base64[$archivo];
    }
}
