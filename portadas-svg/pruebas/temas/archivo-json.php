<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\ArchivoJson;

/** Pruebas de ArchivoJson: leer un JSON de datos, o dar null si no sirve. */

return [
    'ArchivoJson::leer da el objeto o la lista, y null si falta, está roto o es un valor suelto' => function (): void {
        conCarpeta(function (string $dir): void {
            igual(['a' => 1], ArchivoJson::leer(escribirArchivo("$dir/objeto.json", '{"a":1}'), 4));
            igual([1, 2], ArchivoJson::leer(escribirArchivo("$dir/lista.json", '[1,2]'), 4));
            igual(null, ArchivoJson::leer("$dir/no-existe.json", 4));
            igual(null, ArchivoJson::leer(escribirArchivo("$dir/roto.json", '{"a":'), 4));
            igual(null, ArchivoJson::leer(escribirArchivo("$dir/suelto.json", '"texto"'), 4));
            igual(null, ArchivoJson::leer(escribirArchivo("$dir/hondo.json", '{"a":{"b":{"c":1}}}'), 2));
        });
    },
    'ArchivoJson::leer lee también un .json.gz y rechaza uno que no está comprimido' => function (): void {
        conCarpeta(function (string $dir): void {
            $gz = escribirArchivo("$dir/datos.json.gz", (string) gzencode('{"a":1}'));
            igual(['a' => 1], ArchivoJson::leer($gz, 4, true));
            igual(null, ArchivoJson::leer(escribirArchivo("$dir/plano.json.gz", '{"a":1}'), 4, true));
        });
    },
];
