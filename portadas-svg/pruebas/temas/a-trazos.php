<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Salida\Generador;
use PortadasSvg\Texto\Anchos;
use PortadasSvg\Texto\Fuentes;

/** Pruebas del texto a trazos: contornos, letras de fuentes extra y palabras compuestas de antemano. Las funciones auxiliares están en ../ayudas/. */

return [
    'Los contornos de las letras coinciden con la tabla de anchos' => function (): void {
        foreach ([['serif', 'normal', 400], ['serif', 'italic', 400], ['sans', 'normal', 400], ['sans', 'normal', 700]] as [$familia, $estilo, $peso]) {
            $medida = Anchos::de($familia, $estilo, $peso);
            foreach (['A', 'g', 'ñ', 'Ж', 'ω', ' ', '«', '¿'] as $letra) {
                $contorno = Fuentes::contorno($familia, $estilo, $peso, mb_ord($letra));
                if ($contorno === null) {
                    continue; // la serif no tiene todo (sin griego politónico, por ejemplo)
                }
                aproximado($medida->em($letra), $contorno[0] / 1000);
                verdadero(($letra === ' ') === ($contorno[1] === ''), "el contorno de «{$letra}» " . ($contorno[1] === '' ? 'está vacío' : 'no debería estar vacío'));
            }
        }
        verdadero(Fuentes::contorno('serif', 'normal', 400, mb_ord('A')) !== null, 'la serif no tiene la A');
        igual(null, Fuentes::contorno('serif', 'normal', 400, mb_ord('ა')));
        lanza(InvalidArgumentException::class, fn () => Fuentes::contorno('serif', 'normal', 700, 65));
    },

    'Con el texto a trazos, la pieza no lleva texto ni fuentes y se ve donde estaría el texto' => function (): void {
        conCarpeta(function (string $dir): void {
            $libro = libroDeEjemplo(['subtitulo' => 'Con cursiva', 'contratapa' => "Un texto de contratapa.\n\nOtro párrafo, con ñ.", 'editorial' => 'Editorial', 'plantilla' => 'clasica', 'titulo' => 'Título Ωmega Ж']);
            Generador::escribir($libro, "$dir/trazos", true);
            Generador::escribir($libro, "$dir/fuente");
            foreach (['portada', 'contratapa', 'lomo'] as $pieza) {
                $doc = new DOMDocument();
                verdadero($doc->load("$dir/trazos/$pieza.svg"), "$pieza no es XML válido");
                igual(0, $doc->getElementsByTagName('text')->length);
                igual(0, $doc->getElementsByTagName('style')->length);
                $ids = [];
                foreach ($doc->getElementsByTagName('path') as $camino) {
                    $ids[$camino->getAttribute('id')] = true;
                }
                foreach ($doc->getElementsByTagName('use') as $uso) {
                    verdadero(isset($ids[ltrim($uso->getAttribute('xlink:href'), '#')]), "$pieza: un <use> apunta a un contorno que no está");
                    igual('', $uso->getAttribute('href')); // Inkscape 1.2 solo lee xlink:href: el href suelto sobra
                }
            }
            $portada = new DOMDocument();
            $portada->load("$dir/trazos/portada.svg");
            verdadero($portada->getElementsByTagName('use')->length > 20, 'la portada no tiene letras');
            verdadero(str_contains(leer("$dir/trazos/lomo.svg"), 'rotate(90)'), 'el lomo no va girado');
            verdadero(filesize("$dir/trazos/lomo.svg") < filesize("$dir/fuente/lomo.svg"), 'el lomo a trazos no pesa menos que con la fuente');

            // El grupo de una línea empieza donde la empezaría el texto: el título centrado queda centrado en la portada.
            $medidas = new Disposicion($libro);
            $zona = $medidas->pieza('portada');
            $centro = $zona->x + $zona->ancho / 2;
            $titulo = null; // la línea de letra más grande
            $mayor = 0.0;
            foreach ($portada->getElementsByTagName('g') as $grupo) {
                if (preg_match('/translate\(([\d.]+) ([\d.]+)\) scale\(([\d.]+)\)/', $grupo->getAttribute('transform'), $m) === 1 && (float) $m[3] > $mayor) {
                    $mayor = (float) $m[3];
                    $titulo = (float) $m[1];
                }
            }
            verdadero($titulo !== null, 'no se encontró la línea del título');
            // Centrado: empieza a la izquierda del centro de la portada, y no tan a la izquierda como el margen.
            verdadero($titulo < $centro && $titulo > $zona->x + 10, "el título empieza en x = $titulo y el centro está en $centro");

            [$codigo] = correrCli(['ejemplos/entradas/platon-apologia.json', '--trazos', "--salida=$dir/cli"]);
            igual(0, $codigo);
            verdadero(!str_contains(leer("$dir/cli/platon-apologia/contratapa.svg"), '<text'), 'la salida con --trazos lleva <text>');
        });
    },

    'Las letras de una fuente extra se miden y se dibujan con --trazos, y solo con --trazos' => function (): void {
        conCarpeta(function (string $dir): void {
            mkdir("$dir/extra", 0777, true);
            // Una «letra» de mentira: un avance de 1 em y un cuadrado.
            file_put_contents("$dir/extra/chino.json", json_encode(['4304' => [1000, 'M100 0L900 0L900 -800L100 -800Z']]));
            $libro = libroDeEjemplo(['titulo' => 'Tao ა', 'contratapa' => 'Texto.']);
            try {
                // Sin la fuente extra: no hay contorno, y el texto se mide con el ancho medio.
                igual('ა', Anchos::de('serif', 'normal', 400)->noCubiertas('ა'));
                igual('ა', Anchos::de('serif', 'normal', 400)->sinContorno('ა'));
                aproximado(0.551, Anchos::de('serif', 'normal', 400)->em('ა'));
                igual(null, Fuentes::contorno('serif', 'normal', 400, 4304));

                Fuentes::usarExtras("$dir/extra");
                igual([1000, 'M100 0L900 0L900 -800L100 -800Z'], Fuentes::contorno('serif', 'normal', 400, 4304));
                igual([1000, 'M100 0L900 0L900 -800L100 -800Z'], Fuentes::contorno('sans', 'normal', 700, 4304));
                aproximado(1.0, Anchos::de('serif', 'normal', 400)->em('ა')); // ahora mide su ancho real
                igual('ა', Anchos::de('serif', 'normal', 400)->noCubiertas('ა')); // la fuente incrustada sigue sin tenerla
                igual('', Anchos::de('serif', 'normal', 400)->sinContorno('ა'));

                // Con las letras extra, el libro sale a trazos aunque no se pida, y no hay nada que avisar.
                igual([], Generador::avisos($libro));
                igual([], Generador::avisos($libro, true));

                foreach (['trazos' => true, 'sin-pedirlo' => false] as $carpeta => $pedido) {
                    Generador::escribir($libro, "$dir/$carpeta", $pedido);
                    $svg = leer("$dir/$carpeta/lomo.svg");
                    verdadero(str_contains($svg, 'id="ga4304"') && str_contains($svg, 'M100 0L900 0'), "el lomo ($carpeta) no dibuja la letra extra");
                }
                verdadero(str_contains(leer("$dir/sin-pedirlo/medidas.txt"), 'a trazos'), 'medidas.txt no dice que salió a trazos');
                // Un libro que no usa esas letras sigue saliendo con la fuente.
                Generador::escribir(libroDeEjemplo(), "$dir/normal");
                verdadero(str_contains(leer("$dir/normal/portada.svg"), '@font-face'), 'un libro sin letras extra dejó de llevar fuentes');

                [$codigo] = correrCli(['ejemplos/entradas/platon-apologia.json', '--trazos', "--extra=$dir/extra", "--salida=$dir/cli"]);
                igual(0, $codigo);
                [$codigo] = correrCli(['ejemplos/entradas/platon-apologia.json', "--extra=$dir/no-existe"]);
                igual(2, $codigo);
            } finally {
                Fuentes::usarExtras(Rutas::extras());
            }
            igual(null, Fuentes::contorno('serif', 'normal', 400, 4304)); // y deja todo como estaba
        });
    },

    'Las palabras compuestas de antemano se miden, se encuentran con su puntuación y se ordenan de derecha a izquierda' => function (): void {
        conCarpeta(function (string $dir): void {
            mkdir("$dir/extra", 0777, true);
            $primera = 'M0 0L100 0L100 -100Z';
            $segunda = 'M0 0L200 0L200 -100Z';
            $tercera = 'M0 0L300 0L300 -100Z';
            $cuarta = 'M0 0L400 0L400 -100Z';
            file_put_contents("$dir/extra/rtl.formas.json", json_encode([
                'אב' => [1200, 1, [[0, 0, $primera], [600, 0, $segunda]]],
                'גד' => [1000, 1, [[0, 0, $tercera], [500, 0, $cuarta]]],
            ], JSON_UNESCAPED_UNICODE));
            $id = static fn (string $contorno): string => 'f' . substr(md5($contorno), 0, 8);
            try {
                Fuentes::usarExtras("$dir/extra");
                $medida = Anchos::de('serif', 'normal', 400);

                // El ancho es el de la palabra compuesta, no la suma de sus letras sueltas.
                $espacio = $medida->em(' ');
                aproximado(1.2 + $espacio + 1.0, $medida->em('אב גד'));
                // Los signos pegados se separan para encontrar la palabra.
                igual(['«', 'אב', '».'], Fuentes::trozos('«אב».', Fuentes::formas()));
                igual(['Hola', ' ', 'אב', ' ', 'fin'], Fuentes::trozos('Hola אב fin', Fuentes::formas()));
                aproximado($medida->em('«') + 1.2 + $medida->em('».'), $medida->em('«אב».'));
                igual('', $medida->sinContorno('«אב» גד.'));
                igual('ה', $medida->sinContorno('הה אב')); // una palabra que no está compuesta no se dibuja
                igual([], Generador::avisos(libroDeEjemplo(['titulo' => 'אב גד', 'autor' => 'גד']), true));

                // El lomo escribe «título · autor»: el tramo de derecha a izquierda se invierte dentro de la frase.
                Generador::escribir(libroDeEjemplo(['titulo' => 'אב גד', 'autor' => 'Ana']), "$dir/mixta", true);
                $x = static function (string $svg, string $contorno) use ($id): ?float {
                    return preg_match('/<use xlink:href="#' . $id($contorno) . '"[^>]* x="([\d.]+)"/', $svg, $m) === 1 ? (float) $m[1] : null;
                };
                $lomo = leer("$dir/mixta/lomo.svg");
                $alef = $x($lomo, $primera);
                $guimel = $x($lomo, $tercera);
                verdadero($alef !== null && $guimel !== null, 'el lomo no dibuja las palabras');
                verdadero($guimel < $alef, "«גד» (a $guimel) debería quedar a la izquierda de «אב» (a $alef): se leen de derecha a izquierda");

                // Una línea escrita solo con palabras de derecha a izquierda se invierte entera; con varias palabras sueltas, no.
                Generador::escribir(libroDeEjemplo(['titulo' => 'Ana', 'autor' => 'אב גד']), "$dir/pura", true);
                $portada = leer("$dir/pura/portada.svg");
                $alef = $x($portada, $primera);
                $guimel = $x($portada, $tercera);
                verdadero($alef !== null && $guimel !== null && $guimel < $alef, 'el autor, de derecha a izquierda, no se invirtió entero');
            } finally {
                Fuentes::usarExtras(Rutas::extras());
            }
            igual([], Fuentes::formas());
        });
    },

    'Los paquetes de japonés, coreano y chino dan contorno y ancho sin que la persona traiga una fuente' => function (): void {
        foreach (['あ', 'カ', '奥', '。', '한', '글', '们', '汉'] as $letra) {
            $contorno = Fuentes::contorno('serif', 'normal', 400, mb_ord($letra));
            verdadero($contorno !== null && $contorno[0] > 0 && $contorno[1] !== '', "«{$letra}» no tiene contorno");
        }
        // Lo que no está en ningún paquete (el chino tradicional que no comparte el japonés) sigue sin contorno.
        igual(null, Fuentes::contorno('serif', 'normal', 400, mb_ord('經')));
        igual('', Anchos::de('serif', 'normal', 400)->sinContorno('奥の細道 한글'));
        igual('經', Anchos::de('serif', 'normal', 400)->sinContorno('奥經'));
        aproximado(1.0, Anchos::de('serif', 'normal', 400)->em('奥'));
        verdadero(Generador::avisos(libroDeEjemplo(['titulo' => '奥の細道', 'autor' => '松尾芭蕉', 'contratapa' => '월일']), true) === [], 'sin avisos con los paquetes');
        // Una letra que la persona pone en `datos/extra/` manda sobre la del paquete.
        conCarpeta(static function (string $dir): void {
            mkdir("$dir/extra", 0777, true);
            file_put_contents("$dir/extra/propia.json", json_encode([(string) mb_ord('奥') => [500, 'M0 0L1 1Z']]));
            Fuentes::usarExtras("$dir/extra");
            try {
                igual([500, 'M0 0L1 1Z'], Fuentes::contorno('serif', 'normal', 400, mb_ord('奥')));
            } finally {
                Fuentes::usarExtras(Rutas::extras());
            }
        });
    },
];
