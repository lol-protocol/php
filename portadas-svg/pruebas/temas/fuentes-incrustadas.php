<?php

declare(strict_types=1);

use PortadasSvg\Salida\Generador;

/** Pruebas de los trozos de fuente que se incrustan y de las letras que no cubren. */

return [
    'Cada pieza incrusta solo los trozos de fuente que usa' => function (): void {
        conCarpeta(function (string $dir): void {
            $textos = ['subtitulo' => 'Con cursiva', 'contratapa' => 'Un texto de contratapa.', 'editorial' => 'Editorial de prueba'];
            escribirDeEjemplo($textos, "$dir/clasica");
            escribirDeEjemplo(['plantilla' => 'sobria'] + $textos, "$dir/sobria");
            $reglas = static fn (string $ruta, string $estilo): int => substr_count(leer($ruta), "font-style:$estilo;");

            // Portada: el texto lleva tilde (trozos básico y latino) y el subtítulo va en cursiva, sin tilde (solo el básico).
            igual(2, $reglas("$dir/clasica/portada.svg", 'normal'));
            igual(1, $reglas("$dir/clasica/portada.svg", 'italic'));
            // El lomo no usa cursiva; la contratapa, sin tildes, solo el trozo básico.
            igual(0, $reglas("$dir/clasica/lomo.svg", 'italic'));
            igual(1, $reglas("$dir/clasica/contratapa.svg", 'normal'));
            noContiene(leer("$dir/sobria/portada.svg"), 'Source Serif', 'la sobria lleva la serif');
            contiene(leer("$dir/sobria/portada.svg"), "font-family:'Inter'", 'la sobria no incrusta Inter');
            contiene(leer("$dir/sobria/portada.svg"), 'font-weight:700', 'el título de la sobria va en negrita');

            // Cada trozo lleva su unicode-range y es de verdad un archivo woff2.
            verdadero(preg_match('/base64,([A-Za-z0-9+\/=]+)\) format\(\'woff2\'\);unicode-range:(U\+[0-9A-F,\-U+]+)\}/', leer("$dir/clasica/contratapa.svg"), $datos) === 1, 'no hay un trozo completo');
            igual('wOF2', substr((string) base64_decode($datos[1] ?? '', true), 0, 4));
            igual('U+20-7E', $datos[2] ?? '');

            // Los alfabetos solo se incrustan si el texto los usa, y se pagan en peso.
            $abc = libroDeEjemplo(['titulo' => 'Solo ascii', 'autor' => 'Ana']);
            $griego = libroDeEjemplo(['titulo' => 'Solo ascii Ω', 'autor' => 'Ana']);
            $ruso = libroDeEjemplo(['titulo' => 'Война и мир', 'autor' => 'Толстой']);
            foreach (['abc' => $abc, 'griego' => $griego, 'ruso' => $ruso] as $nombre => $libro) {
                Generador::escribir($libro, "$dir/$nombre");
            }
            // (El lomo escribe «título · autor»: el punto medio está en el trozo latino, así que lleva dos.)
            igual(2, $reglas("$dir/abc/lomo.svg", 'normal'));
            igual(3, $reglas("$dir/griego/lomo.svg", 'normal'));
            contiene(leer("$dir/griego/lomo.svg"), 'U+3A3-', 'falta el trozo griego');
            contiene(leer("$dir/ruso/lomo.svg"), 'U+400-', 'falta el trozo cirílico');
            verdadero(filesize("$dir/clasica/lomo.svg") < 40000, 'el lomo pesa más de 40 KB: ' . filesize("$dir/clasica/lomo.svg"));
        });
    },

    'Los avisos dicen qué letras no cubren las fuentes' => function (): void {
        igual([], Generador::avisos(libroDeEjemplo(['titulo' => 'Ñandú: ¿cómo? ¡Ásí! «Ü»'])));
        $avisos = Generador::avisos(libroDeEjemplo(['titulo' => 'Lodz ა', 'autor' => 'Ana ก', 'contratapa' => 'Ok']));
        igual(2, count($avisos));
        verdadero(str_contains($avisos[0], 'El título') && str_contains($avisos[0], 'ა'), $avisos[0]);
        verdadero(str_contains($avisos[1], 'El autor') && str_contains($avisos[1], 'ก'), $avisos[1]);
    },
];
