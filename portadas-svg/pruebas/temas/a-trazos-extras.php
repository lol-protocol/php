<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Salida\Generador;
use PortadasSvg\Texto\Anchos;
use PortadasSvg\Texto\Fuentes;

/** Pruebas de las letras de fuentes extra y de los paquetes de japonés, coreano y chino. */

return [
    'Las letras de una fuente extra se miden y se dibujan con --trazos, y solo con --trazos' => function (): void {
        conCarpeta(function (string $dir): void {
            // Una «letra» de mentira: un avance de 1 em y un cuadrado.
            escribirJson("$dir/extra/chino.json", ['4304' => [1000, 'M100 0L900 0L900 -800L100 -800Z']]);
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
                contiene(leer("$dir/sin-pedirlo/medidas.txt"), 'a trazos', 'medidas.txt no dice que salió a trazos');
                // Un libro que no usa esas letras sigue saliendo con la fuente.
                escribirDeEjemplo([], "$dir/normal");
                contiene(leer("$dir/normal/portada.svg"), '@font-face', 'un libro sin letras extra dejó de llevar fuentes');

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
            escribirJson("$dir/extra/propia.json", [(string) mb_ord('奥') => [500, 'M0 0L1 1Z']]);
            Fuentes::usarExtras("$dir/extra");
            try {
                igual([500, 'M0 0L1 1Z'], Fuentes::contorno('serif', 'normal', 400, mb_ord('奥')));
            } finally {
                Fuentes::usarExtras(Rutas::extras());
            }
        });
    },
];
