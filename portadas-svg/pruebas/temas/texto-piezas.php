<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Texto\Texto;

/** Pruebas de lo que hace el texto en las piezas: escape, límites del panel, subtítulo y accesibilidad. */

return [
    'El título se escapa en el SVG' => function (): void {
        contiene(svgDeEjemplo(['titulo' => 'Ana & Luis']), 'Ana &amp; Luis', 'el & no se escapó');
    },

    'Ningún texto se sale de su panel, con textos largos y en las dos plantillas' => function (): void {
        $fuera = [];
        foreach (librosParaGeometria() as $libro) {
            $plantilla = Plantilla::crear($libro->plantilla);
            $medidas = new Disposicion($libro);
            foreach (cajasDeTexto($plantilla->dibujar($libro, $medidas), $plantilla) as $caja) {
                $panel = panelDe($medidas, $caja, $libro);
                if ($panel === null || !dentro($caja, $panel)) {
                    $fuera[] = "{$libro->plantilla}, solapas {$libro->formato->solapas}, lomo {$libro->formato->lomo} mm: «{$caja['texto']}»";
                }
            }
        }
        verdadero($fuera === [], "textos fuera de su panel:\n  " . implode("\n  ", array_slice($fuera, 0, 8)));
    },

    'El subtítulo deja bajo el título un espacio proporcional a su tamaño' => function (): void {
        $apretados = [];
        foreach (plantillasConAdornos() as $plantilla) {
            foreach (['Hola', 'Apología de Sócrates', 'Diálogos de Platón sobre la justicia, el alma, el amor y la ciudad ideal, con notas'] as $titulo) {
                $libro = libroDeEjemplo(['plantilla' => $plantilla, 'titulo' => $titulo, 'subtitulo' => 'SUBTITULO-PRUEBA']);
                $plantillaObjeto = Plantilla::crear($plantilla);
                $cajas = array_filter(
                    cajasDeTexto($plantillaObjeto->dibujar($libro, new Disposicion($libro), 'portada'), $plantillaObjeto),
                    static fn (array $caja): bool => !$caja['girado'],
                );
                $tituloCaja = null;
                $subtituloCaja = null;
                foreach ($cajas as $caja) {
                    if (str_contains($caja['texto'], 'SUBTITULO-PRUEBA')) {
                        $subtituloCaja = $caja;
                    } elseif (str_contains($caja['texto'], explode(' ', $titulo)[0])) {
                        $tituloCaja = $caja;
                    }
                }
                if ($tituloCaja === null || $subtituloCaja === null) {
                    throw new RuntimeException("no se encontró el título o el subtítulo de «{$titulo}»");
                }
                $espacio = $subtituloCaja['y0'] - $tituloCaja['y1'];
                if ($espacio < 0.3 * $tituloCaja['tamano'] - 1e-6) {
                    $apretados[] = sprintf('%s, «%s»: %.1f mm bajo un título de %.1f mm', $plantilla, $titulo, $espacio, $tituloCaja['tamano']);
                }
            }
        }
        verdadero($apretados === [], "subtítulo demasiado cerca del título:\n  " . implode("\n  ", $apretados));
    },

    'Un salto de página pegado en un texto no rompe los SVG' => function (): void {
        conCarpeta(function (string $dir): void {
            escribirDeEjemplo(['titulo' => "Título\x0Ccon control", 'contratapa' => "Texto\x0Bcon otro", 'solapas_mm' => 90], $dir);
            libxml_use_internal_errors(true);
            foreach (glob("$dir/*.svg") ?: [] as $archivo) {
                documentoXml($archivo);
            }
        });
    },

    'Cada SVG se anuncia como imagen con título, descripción e idioma' => function (): void {
        conCarpeta(function (string $dir): void {
            escribirDeEjemplo(['subtitulo' => 'Sub', 'contratapa' => "Primer párrafo.\n\nSegundo   párrafo.", 'idioma' => 'pt-BR'], "$dir/libro");
            foreach (['portada', 'contratapa', 'lomo', 'cubierta-completa'] as $pieza) {
                $doc = documentoXml("$dir/libro/$pieza.svg");
                $raiz = $doc->documentElement ?? throw new RuntimeException("$pieza no tiene raíz");
                igual('img', $raiz->getAttribute('role'));
                igual('titulo descripcion', $raiz->getAttribute('aria-labelledby'));
                igual('pt-BR', $raiz->getAttribute('lang'));
                igual('pt-BR', $raiz->getAttributeNS('http://www.w3.org/XML/1998/namespace', 'lang'));
                contiene(textoDe($doc, 'title'), 'Título de prueba', 'el título no nombra el libro');
                contiene(textoDe($doc, 'desc'), '«Título de prueba»: Sub, de Autor de prueba.', "la descripción de $pieza no dice de qué libro es");
            }
            $desc = documentoXml("$dir/libro/contratapa.svg");
            contiene(textoDe($desc, 'desc'), 'Primer párrafo. Segundo párrafo.', 'la descripción de la contratapa no lleva su texto');
            rechazaLibro(['idioma' => 'español']);
            igual('es', libroDeEjemplo()->idioma);
        });
    },
];
