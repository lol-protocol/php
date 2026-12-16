<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Salida\Generador;
use PortadasSvg\Texto\Anchos;
use PortadasSvg\Texto\Fuentes;

/** Pruebas de las fuentes incrustadas y del ancho del texto. Las funciones auxiliares están en ../ayudas/. */

return [
    'La tabla de anchos coincide con las medidas de un navegador' => function (): void {
        // Anchos en em medidos con Chromium (canvas.measureText a 1000 px, con kerning) usando los mismos
        // archivos de fuentes/woff2/. Son la referencia independiente de la tabla. La tabla ignora el kerning, que solo
        // acorta, así que nunca debe quedar por debajo de lo medido y se pasa como mucho un 4,5 %.
        $medidos = [
            ['serif', 'normal', 400, 'Apología de Sócrates', 9.806],
            ['serif', 'normal', 400, 'En el año 399 a. C., Sócrates comparece ante un jurado de ciudadanos atenienses acusado de impiedad y de corromper a la juventud.', 62.417],
            ['serif', 'normal', 400, 'Diálogos de Platón sobre la justicia, el alma, el amor y la ciudad ideal', 32.570],
            ['serif', 'normal', 400, 'MARCO TULIO CICERÓN AURELIANO DE LA ACADEMIA', 26.632],
            ['serif', 'normal', 400, 'Edición de ejemplo · Clásicos', 13.761],
            ['serif', 'normal', 400, 'Wagner y Valdés: AVATAR Tipo', 14.532],
            ['serif', 'italic', 400, 'Defensa ante el jurado de Atenas', 14.088],
            ['serif', 'italic', 400, 'Traducción de Patricio de Azcárate', 15.213],
            ['sans', 'normal', 400, 'Tratado militar chino atribuido al general Sun Tzu, que según la tradición lo escribió', 39.367],
            ['sans', 'normal', 400, 'SUN TZU', 4.439],
            ['sans', 'normal', 400, 'Edición de ejemplo · Clásicos', 13.809],
            ['sans', 'normal', 700, 'El arte de la guerra', 9.101],
            ['sans', 'normal', 700, 'Diálogos de Platón sobre la justicia', 16.930],
        ];
        $mal = [];
        foreach ($medidos as [$familia, $estilo, $peso, $texto, $navegador]) {
            $tabla = Anchos::de($familia, $estilo, $peso)->em($texto);
            if ($tabla < $navegador * 0.999 || $tabla > $navegador * 1.045) {
                $mal[] = sprintf('%s/%s/%d «%s»: tabla %.3f, navegador %.3f', $familia, $estilo, $peso, mb_substr($texto, 0, 30), $tabla, $navegador);
            }
        }
        verdadero($mal === [], "la tabla se aleja del navegador:\n  " . implode("\n  ", $mal));
    },

    'Anchos rechaza una cara que no está en la tabla y avisa de las letras que la fuente no tiene' => function (): void {
        lanza(RuntimeException::class, fn () => Anchos::de('serif', 'normal', 700));
        lanza(RuntimeException::class, fn () => Anchos::de('script', 'normal', 400));

        $serif = Anchos::de('serif', 'normal', 400);
        igual('道', $serif->noCubiertas('道Lukasz ñ áé'));
        igual('', $serif->noCubiertas('Apología de Sócrates, «ñandú» — ¿sí?'));
        // Hay latín extendido, griego y cirílico.
        igual('', $serif->noCubiertas('Łukasz Şahin Čapek Ελλάς Война и мир'));
        // El griego politónico solo lo trae Inter, la fuente de la plantilla sobria.
        igual('Ἀῆ', $serif->noCubiertas('Ἀθῆναι'));
        igual('', Anchos::de('sans', 'normal', 400)->noCubiertas('Ἀθῆναι'));
        // Una letra que la fuente no tiene cuenta como la media de las minúsculas, no como cero.
        aproximado(0.551, $serif->em('道'));
    },

    'Cada pieza incrusta solo los trozos de fuente que usa' => function (): void {
        conCarpeta(function (string $dir): void {
            $textos = ['subtitulo' => 'Con cursiva', 'contratapa' => 'Un texto de contratapa.', 'editorial' => 'Editorial de prueba'];
            Generador::escribir(libroDeEjemplo($textos), "$dir/clasica");
            Generador::escribir(libroDeEjemplo(['plantilla' => 'sobria'] + $textos), "$dir/sobria");
            $reglas = static fn (string $ruta, string $estilo): int => substr_count(leer($ruta), "font-style:$estilo;");

            // Portada: el texto lleva tilde (trozos básico y latino) y el subtítulo va en cursiva, sin tilde (solo el básico).
            igual(2, $reglas("$dir/clasica/portada.svg", 'normal'));
            igual(1, $reglas("$dir/clasica/portada.svg", 'italic'));
            // El lomo no usa cursiva; la contratapa, sin tildes, solo el trozo básico.
            igual(0, $reglas("$dir/clasica/lomo.svg", 'italic'));
            igual(1, $reglas("$dir/clasica/contratapa.svg", 'normal'));
            verdadero(!str_contains(leer("$dir/sobria/portada.svg"), 'Source Serif'), 'la sobria lleva la serif');
            verdadero(str_contains(leer("$dir/sobria/portada.svg"), "font-family:'Inter'"), 'la sobria no incrusta Inter');
            verdadero(str_contains(leer("$dir/sobria/portada.svg"), 'font-weight:700'), 'el título de la sobria va en negrita');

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
            verdadero(str_contains(leer("$dir/griego/lomo.svg"), 'U+3A3-'), 'falta el trozo griego');
            verdadero(str_contains(leer("$dir/ruso/lomo.svg"), 'U+400-'), 'falta el trozo cirílico');
            verdadero(filesize("$dir/clasica/lomo.svg") < 40000, 'el lomo pesa más de 40 KB: ' . filesize("$dir/clasica/lomo.svg"));
        });
    },

    'Fuentes rechaza una familia o una cara que no tiene' => function (): void {
        lanza(InvalidArgumentException::class, fn () => Fuentes::pila('script'));
        lanza(InvalidArgumentException::class, fn () => Fuentes::estilo(['x' => ['familia' => 'sans', 'estilo' => 'italic', 'peso' => 400, 'texto' => 'a']]));
        lanza(InvalidArgumentException::class, fn () => Fuentes::estilo(['x' => ['familia' => 'serif', 'estilo' => 'normal', 'peso' => 700, 'texto' => 'a']]));
        lanza(InvalidArgumentException::class, fn () => Fuentes::estilo(['x' => ['familia' => 'script', 'estilo' => 'normal', 'peso' => 400, 'texto' => 'a']]));
        igual('', Fuentes::estilo([]));
        // Un texto sin ninguna letra que las fuentes tengan no incrusta nada.
        igual('', Fuentes::estilo(['x' => ['familia' => 'sans', 'estilo' => 'normal', 'peso' => 400, 'texto' => '道']]));
    },

    'Los avisos dicen qué letras no cubren las fuentes' => function (): void {
        igual([], Generador::avisos(libroDeEjemplo(['titulo' => 'Ñandú: ¿cómo? ¡Ásí! «Ü»'])));
        $avisos = Generador::avisos(libroDeEjemplo(['titulo' => 'Lodz 道', 'autor' => 'Ana 德', 'contratapa' => 'Ok']));
        igual(2, count($avisos));
        verdadero(str_contains($avisos[0], 'El título') && str_contains($avisos[0], '道'), $avisos[0]);
        verdadero(str_contains($avisos[1], 'El autor') && str_contains($avisos[1], '德'), $avisos[1]);
    },

    'font-weight acepta palabras de CSS y números, y rechaza lo demás con un mensaje claro' => function (): void {
        $plantilla = Plantilla::crear('sobria');
        igual(Anchos::de('sans', 'normal', 700)->em('Hola'), $plantilla->medidaDe(['font-weight' => 'bolder'])->em('Hola'));
        igual(Anchos::de('sans', 'normal', 400)->em('Hola'), $plantilla->medidaDe(['font-weight' => 'lighter'])->em('Hola'));
        igual(Anchos::de('sans', 'normal', 700)->em('Hola'), $plantilla->medidaDe(['font-weight' => '700'])->em('Hola'));
        igual(Anchos::de('sans', 'normal', 700)->em('Hola'), $plantilla->medidaDe(['font-weight' => 700])->em('Hola'));
        foreach (['semi', '', 0, 1001, -5] as $malo) {
            try {
                $plantilla->medidaDe(['font-weight' => $malo]);
                throw new RuntimeException("aceptó «{$malo}»");
            } catch (InvalidArgumentException $error) {
                verdadero(str_contains($error->getMessage(), 'font-weight no válido'), $error->getMessage());
            }
        }
    },
];
