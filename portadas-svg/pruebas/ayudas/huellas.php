<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Numeros;
use PortadasSvg\Dibujo\Adornos\Adorno;
use PortadasSvg\Dibujo\Adornos\Motivo;
use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Libro\Catalogo;

/** Las huellas de los dibujos (`pruebas/referencias/dibujos.json`), para que no cambien sin querer. */

/**
 * Huella de un dibujo: el md5 de su SVG con los números redondeados a dos decimales, para que una diferencia de
 * la última cifra al calcular una curva (senos y cosenos cambian algo entre plataformas) no la altere.
 */
function huella(string $svg): string
{
    return md5((string) preg_replace_callback('/-?\d+\.\d+/', static fn (array $m): string => (string) Numeros::redondear((float) $m[0], 2), $svg));
}

/**
 * Una huella de cada dibujo que hacen las plantillas, los adornos y los motivos, con un libro fijo: es la red
 * contra cambios que nadie se propuso. Si cambias a propósito cómo se ve algo, regenera el archivo con
 * `php pruebas/ejecutar.php --actualizar-dibujos` y mira en el diff qué dibujos cambiaron.
 *
 * @return array<string, string>
 */
function huellasDeDibujos(): array
{
    $huellas = [];
    $tradiciones = array_column(Catalogo::tradiciones(), 'slug');
    $categorias = array_column(Catalogo::categorias(), 'slug');
    $zona = new Rectangulo(10.0, 20.0, 60.0, 6.0);
    foreach ($tradiciones as $tradicion) {
        $adorno = Adorno::de($tradicion);
        $huellas["adorno $tradicion friso"] = huella($adorno->friso($zona, '#000000'));
        $huellas["adorno $tradicion emblema"] = huella($adorno->emblema(50.0, 60.0, 4.4, '#000000'));
        $huellas["adorno $tradicion emblema grande"] = huella($adorno->emblema(50.0, 60.0, 34.0, '#000000', 0.3));
    }
    foreach ($categorias as $categoria) {
        $huellas["motivo $categoria"] = huella(Motivo::dibujar($categoria, 50.0, 60.0, 6.5, '#000000'));
    }
    // Cada plantilla con cada tradición, y una categoría distinta por vuelta para pasar por todos los motivos.
    $vuelta = 0;
    foreach (array_keys(Plantilla::disponibles()) as $plantilla) {
        foreach ([null, ...$tradiciones] as $tradicion) {
            $libro = libroDeEjemplo([
                'plantilla' => $plantilla,
                'subtitulo' => 'Un subtítulo de prueba',
                'traductor' => 'Traductor de prueba',
                'editorial' => 'Editorial de prueba',
                'cita' => 'Una cita de prueba.',
                'contratapa' => 'Un texto de contratapa de prueba.',
                'paginas' => 224,
                'categoria' => $categorias[$vuelta++ % count($categorias)],
            ] + ($tradicion === null ? [] : ['tradicion' => $tradicion]));
            $objeto = Plantilla::crear($plantilla);
            foreach (['portada', 'contratapa', 'lomo'] as $vista) {
                $huellas["$plantilla " . ($tradicion ?? 'sin tradición') . " $vista"] = huella($objeto->dibujar($libro, new Disposicion($libro), $vista));
            }
        }
    }

    return $huellas;
}
