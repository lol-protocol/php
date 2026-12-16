<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Color;
use PortadasSvg\Libro\Lectura\LectorDeFormato;
use PortadasSvg\Salida\Generador;

/** Pruebas del diseño: formatos con nombre, tema, volumen, logo en el lomo y las plantillas ilustrada y cartel. Las funciones auxiliares están en ../ayudas/. */

return [
    'Un formato con nombre da las medidas, y uno que no existe da error' => function (): void {
        $libro = libroDeEjemplo(['formato' => 'Bolsillo']);
        aproximado(110.0, $libro->formato->ancho);
        aproximado(178.0, $libro->formato->alto);
        foreach (LectorDeFormato::FORMATOS as $nombre => [$ancho, $alto]) {
            aproximado($ancho, libroDeEjemplo(['formato' => $nombre])->formato->ancho);
            aproximado($alto, libroDeEjemplo(['formato' => $nombre])->formato->alto);
        }
        lanza(InvalidArgumentException::class, static fn () => libroDeEjemplo(['formato' => 'gigante']));
        // El formato como objeto con medidas sigue valiendo.
        aproximado(120.0, libroDeEjemplo(['formato' => ['ancho_mm' => 120, 'alto_mm' => 190]])->formato->ancho);
    },

    'El tema pone la paleta clara u oscura, y uno desconocido da error' => function (): void {
        $claro = libroDeEjemplo(['tema' => 'claro', 'plantilla' => 'sobria', 'categoria' => 'filosofia']);
        $oscuro = libroDeEjemplo(['tema' => 'oscuro', 'plantilla' => 'clasica', 'categoria' => 'filosofia']);
        verdadero(Color::esClaro($claro->colores['fondo']), 'el tema claro tiene fondo claro, aunque la plantilla sea oscura');
        verdadero(!Color::esClaro($oscuro->colores['fondo']), 'el tema oscuro tiene fondo oscuro, aunque la plantilla sea clara');
        foreach ([$claro, $oscuro] as $libro) {
            verdadero(Color::contraste($libro->colores['fondo'], $libro->colores['texto']) >= 7.0, 'el texto se lee bien en el tema');
            verdadero(Color::contraste($libro->colores['fondo'], $libro->colores['acento']) >= 3.0, 'el acento se ve en el tema');
        }
        // Sin categoría, el tema también vale.
        verdadero(!Color::esClaro(libroDeEjemplo(['tema' => 'oscuro'])->colores['fondo']), 'el tema oscuro sin categoría');
        lanza(InvalidArgumentException::class, static fn () => libroDeEjemplo(['tema' => 'sepia']));
    },

    'El volumen va en el pie y en el lomo: en grande si es ancho, y en el texto girado si es estrecho' => function (): void {
        conCarpeta(static function (string $dir): void {
            Generador::escribir(libroDeEjemplo(['volumen' => '3', 'coleccion' => 'Clásicos', 'editorial' => 'Ed']), "$dir/ancho");
            Generador::escribir(libroDeEjemplo(['volumen' => '3', 'lomo_mm' => 4]), "$dir/estrecho");
            Generador::escribir(libroDeEjemplo(['volumen' => '3', 'lomo_mm' => 4, 'idioma' => 'fr']), "$dir/fr");
            Generador::escribir(libroDeEjemplo(['coleccion' => 'Clásicos']), "$dir/sin");
            verdadero(str_contains(leer("$dir/ancho/contratapa.svg"), 'Clásicos · Vol. 3'), 'el pie lleva colección y volumen');
            verdadero(str_contains(leer("$dir/ancho/lomo.svg"), '>3</tspan>') && !str_contains(leer("$dir/ancho/lomo.svg"), 'Vol.'), 'el lomo ancho lleva el número en grande');
            verdadero(str_contains(leer("$dir/estrecho/lomo.svg"), 'Vol. 3'), 'el lomo estrecho lo lleva en el texto');
            verdadero(str_contains(leer("$dir/fr/lomo.svg"), 'T. 3'), 'en francés es «T. 3»');
            verdadero(!str_contains(leer("$dir/sin/lomo.svg"), 'Vol.') && !str_contains(leer("$dir/sin/lomo.svg"), '<tspan'), 'sin volumen no se escribe nada');
        });
    },

    'El logo va abajo del lomo ancho, y el motivo sube sobre él' => function (): void {
        conCarpeta(static function (string $dir): void {
            file_put_contents("$dir/logo.svg", '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>');
            Generador::escribir(libroDeEjemplo(['logo' => "$dir/logo.svg", 'categoria' => 'filosofia']), "$dir/ancho");
            Generador::escribir(libroDeEjemplo(['logo' => "$dir/logo.svg", 'lomo_mm' => 4]), "$dir/estrecho");
            Generador::escribir(libroDeEjemplo(['categoria' => 'filosofia']), "$dir/sin");
            $ancho = leer("$dir/ancho/lomo.svg");
            verdadero(str_contains($ancho, '<image '), 'el lomo ancho lleva el logo');
            verdadero(!str_contains(leer("$dir/estrecho/lomo.svg"), '<image '), 'el estrecho no');
            verdadero(strlen($ancho) > strlen(leer("$dir/sin/lomo.svg")), 'el logo y el motivo conviven');
        });
    },

    'Las plantillas geométrica y monograma dibujan sus formas, la inicial y el título' => function (): void {
        conCarpeta(static function (string $dir): void {
            Generador::escribir(libroDeEjemplo(['plantilla' => 'geometrica', 'titulo' => 'Dune']), "$dir/g");
            Generador::escribir(libroDeEjemplo(['plantilla' => 'monograma', 'titulo' => '¿Quién? Yo', 'tradicion' => 'griega']), "$dir/m");
            $g = leer("$dir/g/portada.svg");
            verdadero(str_contains($g, '<circle') && str_contains($g, '<path') && str_contains($g, 'Dune'), 'geométrica: círculo, cuarto de círculo y título');
            $m = leer("$dir/m/portada.svg");
            verdadero(str_contains($m, '>Q<'), 'monograma: la inicial es la primera letra, sin la «¿»');
            verdadero(str_contains($m, 'text-anchor="middle"'), 'monograma: centrado');
        });
    },
];
