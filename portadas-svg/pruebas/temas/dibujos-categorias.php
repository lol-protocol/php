<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Color;
use PortadasSvg\Dibujo\Degradado;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Catalogo;

/** Pruebas del degradado y de los colores de cada categoría. */

return [
    'Degradado rechaza tipo, ángulo y colores no válidos' => function (): void {
        lanza(InvalidArgumentException::class, fn () => Degradado::desdeArray(['tipo' => 'cónico'], '#ffffff', '#000000'));
        lanza(InvalidArgumentException::class, fn () => Degradado::desdeArray(['angulo' => 'x'], '#ffffff', '#000000'));
        lanza(InvalidArgumentException::class, fn () => Degradado::desdeArray(['colores' => ['#000000']], '#ffffff', '#000000'));
        lanza(InvalidArgumentException::class, fn () => Degradado::desdeArray(['colores' => ['#000000', 'rojo']], '#ffffff', '#000000'));
        rechazaLibro(['degradado' => ['tipo' => 'cónico']]);
    },

    'La categoría da el color del libro, y los colores propios mandan' => function (): void {
        igual('#ff0000', Color::hsl(0.0, 1.0, 0.5));
        igual('#00ff00', Color::hsl(120.0, 1.0, 0.5));
        igual('#0000ff', Color::hsl(-120.0, 1.0, 0.5));
        igual('#808080', Color::hsl(200.0, 0.0, 0.5));

        $sin = libroDeEjemplo();
        $con = libroDeEjemplo(['categoria' => 'filosofia']);
        $propios = libroDeEjemplo(['categoria' => 'filosofia', 'colores' => ['fondo' => '#112233']]);
        verdadero($sin->colores !== $con->colores, 'la categoría no cambia los colores');
        igual('#112233', $propios->colores['fondo']);
        igual($con->colores['acento'], $propios->colores['acento']);
        igual($con->colores, libroDeEjemplo(['categoria' => 'Filosofía y ensayo'])->colores);
        // Las dos plantillas dan colores distintos para una misma categoría: una clara y una oscura.
        verdadero(Color::esClaro($con->colores['fondo']) && !Color::esClaro(libroDeEjemplo(['categoria' => 'filosofia', 'plantilla' => 'sobria'])->colores['fondo']), 'la clásica es clara y la sobria oscura');
    },

    'Los colores de cada categoría se leen: texto y acento tienen contraste con el fondo' => function (): void {
        $luz = static function (string $hex): float {
            $canal = static fn (int $c): float => ($c /= 255) <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
            [$r, $g, $b] = Color::rgb($hex);

            return 0.2126 * $canal($r) + 0.7152 * $canal($g) + 0.0722 * $canal($b);
        };
        $contraste = static function (string $a, string $b) use ($luz): float {
            [$mas, $menos] = $luz($a) >= $luz($b) ? [$luz($a), $luz($b)] : [$luz($b), $luz($a)];

            return ($mas + 0.05) / ($menos + 0.05);
        };

        $mal = [];
        foreach (Catalogo::categorias() as $categoria) {
            foreach (plantillasConAdornos() as $plantilla) {
                $colores = Plantilla::crear($plantilla)->paleta((float) $categoria['tono']);
                $texto = $contraste($colores['texto'], $colores['fondo']);
                $acento = $contraste($colores['acento'], $colores['fondo']);
                if ($texto < 7.0) {
                    $mal[] = sprintf('%s %s: texto %.1f:1', $categoria['slug'], $plantilla, $texto);
                }
                if ($acento < 3.0) {
                    $mal[] = sprintf('%s %s: acento %.1f:1', $categoria['slug'], $plantilla, $acento);
                }
            }
        }
        verdadero($mal === [], "contraste insuficiente:\n  " . implode("\n  ", $mal));
    },
];
