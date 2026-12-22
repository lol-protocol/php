<?php

declare(strict_types=1);

use PortadasSvg\Salida\Generador;

/** Pruebas de las piezas que escribe el generador y de lo que lleva cada una. */

return [
    'Generador escribe SVG bien formados, y el sobrelomo solo con solapas' => function (): void {
        conCarpeta(function (string $dir): void {

            $sin = escribirDeEjemplo([], "$dir/sin");
            igual(['portada.svg', 'contratapa.svg', 'lomo.svg', 'cubierta-completa.svg', 'medidas.txt'], $sin);

            $con = escribirDeEjemplo(['solapas_mm' => 90], "$dir/con");
            igual(['portada.svg', 'contratapa.svg', 'lomo.svg', 'sobrelomo.svg', 'medidas.txt'], $con);
            foreach (glob("$dir/con/*.svg") ?: [] as $archivo) {
                $xml = documentoXml($archivo);
            }

        });
    },

    'El proyecto no tiene HTML ni JS' => function (): void {
        $archivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2), FilesystemIterator::SKIP_DOTS));
        $prohibidos = [];
        foreach ($archivos as $archivo) {
            if (!$archivo instanceof SplFileInfo) {
                continue;
            }
            if (in_array(strtolower($archivo->getExtension()), ['html', 'htm', 'js', 'mjs', 'cjs'], true)) {
                $prohibidos[] = $archivo->getPathname();
            }
        }
        igual([], $prohibidos);
    },

    'Escribir de nuevo quita las piezas que ya no tocan' => function (): void {
        conCarpeta(function (string $dir): void {
            escribirDeEjemplo(['solapas_mm' => 90], $dir);
            $sinSolapas = escribirDeEjemplo([], $dir);

            igual(['portada.svg', 'contratapa.svg', 'lomo.svg', 'cubierta-completa.svg', 'medidas.txt'], $sinSolapas);
            verdadero(!is_file("$dir/sobrelomo.svg"), 'sigue en la carpeta el sobrelomo de la escritura anterior');
            noContiene(leer("$dir/medidas.txt"), 'sobrelomo.svg', 'medidas.txt sigue listando el sobrelomo');
        });
    },

    'Cada pieza lleva solo su parte del dibujo' => function (): void {
        conCarpeta(function (string $dir): void {
            // El título sale en el <title> de todas las piezas, así que la portada se identifica por su subtítulo.
            escribirDeEjemplo([
                'subtitulo' => 'SUBTITULO-X',
                'contratapa' => 'TEXTO-CONTRATAPA',
                'solapa_contratapa' => 'TEXTO-SOLAPA-C',
                'solapa_portada' => 'TEXTO-SOLAPA-P',
                'solapas_mm' => 90,
            ], $dir);
            // El título y la descripción de cada pieza nombran el libro y, en la contratapa, su texto: no cuentan como dibujo.
            $esta = static fn (string $archivo, string $texto): bool => str_contains((string) preg_replace('#<(title|desc)\b[^>]*>.*?</\1>#s', '', leer("$dir/$archivo")), $texto);

            verdadero($esta('portada.svg', 'SUBTITULO-X'), 'la portada no lleva su subtítulo');
            verdadero(!$esta('portada.svg', 'TEXTO-CONTRATAPA') && !$esta('portada.svg', 'TEXTO-SOLAPA'), 'portada.svg arrastra otros paneles');
            verdadero($esta('contratapa.svg', 'TEXTO-CONTRATAPA'), 'la contratapa no lleva su texto');
            verdadero(!$esta('contratapa.svg', 'SUBTITULO-X') && !$esta('contratapa.svg', 'TEXTO-SOLAPA'), 'contratapa.svg arrastra otros paneles');
            verdadero(!$esta('lomo.svg', 'SUBTITULO-X') && !$esta('lomo.svg', 'TEXTO-CONTRATAPA') && !$esta('lomo.svg', 'TEXTO-SOLAPA'), 'lomo.svg arrastra otros paneles');
            foreach (['SUBTITULO-X', 'TEXTO-CONTRATAPA', 'TEXTO-SOLAPA-C', 'TEXTO-SOLAPA-P'] as $texto) {
                verdadero($esta('sobrelomo.svg', $texto), "sobrelomo.svg no lleva $texto");
            }
        });
    },
];
