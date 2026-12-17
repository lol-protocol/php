<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\EsquemaJson;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Libro\Lista\ColumnasDeLista;
use PortadasSvg\Salida\Generador;

/** Pruebas del libro, sus medidas y la salida de las piezas. Las funciones auxiliares están en ../ayudas/. */

return [
    'Medidas de cubierta con solapas (sobrelomo)' => function (): void {
        $medidas = new Disposicion(libroDeEjemplo(['solapas_mm' => 90]));
        aproximado(461.6, $medidas->anchoTotal); // 2·3 + 2·90 + 2·135 + 5,6
        aproximado(216.0, $medidas->altoTotal);
        aproximado(233.6, $medidas->pieza('portada')->x); // 3 + 90 + 135 + 5,6
        aproximado(275.6, $medidas->vista('cubierta')->ancho); // contratapa, lomo y portada, sin solapas
        aproximado(461.6, $medidas->vista('sobrelomo')->ancho);
    },

    'Medidas sin solapas: el sangrado queda en el borde exterior' => function (): void {
        $medidas = new Disposicion(libroDeEjemplo(['paginas' => 96]));
        aproximado(280.8, $medidas->anchoTotal); // 2·3 + 2·135 + 4,8
        aproximado(0.0, $medidas->vista('contratapa')->x);
        aproximado(138.0, $medidas->vista('contratapa')->ancho); // 3 de sangrado + 135
        aproximado(138.0, $medidas->vista('portada')->ancho);
        aproximado(280.8, $medidas->vista('portada')->x + $medidas->vista('portada')->ancho);
    },

    'El lomo se puede fijar a mano' => function (): void {
        $medidas = new Disposicion(libroDeEjemplo(['lomo_mm' => 7]));
        aproximado(283.0, $medidas->anchoTotal);
    },

    'Libro rechaza los datos que no tienen sentido' => function (): void {
        lanza(InvalidArgumentException::class, fn () => Libro::desdeArray('x', ['autor' => 'A', 'paginas' => 10]));
        lanza(InvalidArgumentException::class, fn () => libroDeEjemplo(['plantilla' => 'inexistente']));
        lanza(InvalidArgumentException::class, fn () => libroDeEjemplo(['colores' => ['fondo' => '#xyz']]));
        lanza(InvalidArgumentException::class, fn () => libroDeEjemplo(['colores' => ['borde' => '#000000']]));
        lanza(InvalidArgumentException::class, fn () => libroDeEjemplo(['solapas_mm' => 20]));
        lanza(InvalidArgumentException::class, fn () => libroDeEjemplo(['paginas' => null]));
        lanza(InvalidArgumentException::class, fn () => libroDeEjemplo(['lomo_direccion' => 'raro']));
    },

    'Plantilla::crear rechaza una plantilla que no existe' => function (): void {
        lanza(InvalidArgumentException::class, fn () => Plantilla::crear('inexistente'));
    },

    'Generador escribe SVG bien formados, y el sobrelomo solo con solapas' => function (): void {
        conCarpeta(function (string $dir): void {

            $sin = Generador::escribir(libroDeEjemplo(), "$dir/sin");
            igual(['portada.svg', 'contratapa.svg', 'lomo.svg', 'cubierta-completa.svg', 'medidas.txt'], $sin);

            $con = Generador::escribir(libroDeEjemplo(['solapas_mm' => 90]), "$dir/con");
            igual(['portada.svg', 'contratapa.svg', 'lomo.svg', 'sobrelomo.svg', 'medidas.txt'], $con);
            foreach (glob("$dir/con/*.svg") ?: [] as $archivo) {
                $xml = new DOMDocument();
                verdadero($xml->loadXML(leer($archivo)), "$archivo no es XML válido");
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

    'Libro pone límites a las medidas y el error nombra el campo' => function (): void {
        $fueraDeLimites = [
            [['formato' => ['ancho_mm' => 5000]], 'ancho_mm'],
            [['formato' => ['alto_mm' => 5000]], 'alto_mm'],
            [['sangrado_mm' => 50], 'sangrado_mm'],
            [['solapas_mm' => 200], 'solapas_mm'], // más anchas que la portada (135 mm)
            [['lomo_mm' => 1000], 'lomo_mm'],
            [['paginas' => 100000], 'paginas'], // un lomo calculado de 5 m
            [['grosor_hoja_mm' => 5], 'grosor_hoja_mm'],
        ];
        foreach ($fueraDeLimites as [$cambios, $campo]) {
            try {
                libroDeEjemplo($cambios);
            } catch (InvalidArgumentException $error) {
                verdadero(str_contains($error->getMessage(), $campo), "el error no nombra '$campo': " . $error->getMessage());
                continue;
            }
            throw new RuntimeException("se aceptó un valor fuera de límites: $campo");
        }

        // Justo en el límite sigue siendo válido.
        libroDeEjemplo(['formato' => ['ancho_mm' => 500, 'alto_mm' => 500], 'sangrado_mm' => 10, 'solapas_mm' => 500, 'lomo_mm' => 150]);
        libroDeEjemplo(['grosor_hoja_mm' => 0.5, 'paginas' => 300]);
    },

    'Escribir de nuevo quita las piezas que ya no tocan' => function (): void {
        conCarpeta(function (string $dir): void {
            Generador::escribir(libroDeEjemplo(['solapas_mm' => 90]), $dir);
            $sinSolapas = Generador::escribir(libroDeEjemplo(), $dir);

            igual(['portada.svg', 'contratapa.svg', 'lomo.svg', 'cubierta-completa.svg', 'medidas.txt'], $sinSolapas);
            verdadero(!is_file("$dir/sobrelomo.svg"), 'sigue en la carpeta el sobrelomo de la escritura anterior');
            verdadero(!str_contains(leer("$dir/medidas.txt"), 'sobrelomo.svg'), 'medidas.txt sigue listando el sobrelomo');
        });
    },

    'Un JSON roto nombra el archivo que falla' => function (): void {
        $ruta = sys_get_temp_dir() . '/portadas-svg-roto-' . bin2hex(random_bytes(4)) . '.json';
        file_put_contents($ruta, '{"titulo": "x",}');
        try {
            Libro::desdeArchivo($ruta);
            throw new RuntimeException('no lanzó con un JSON roto');
        } catch (InvalidArgumentException $error) {
            verdadero(str_contains($error->getMessage(), $ruta), 'el mensaje no nombra el archivo: ' . $error->getMessage());
        } finally {
            unlink($ruta);
        }
    },

    'Los paneles de cada vista' => function (): void {
        $con = new Disposicion(libroDeEjemplo(['solapas_mm' => 90]));
        igual(['contratapa', 'lomo', 'portada'], $con->paneles('cubierta'));
        igual(['solapa-contratapa', 'contratapa', 'lomo', 'portada', 'solapa-portada'], $con->paneles('sobrelomo'));
        igual(['contratapa', 'lomo', 'portada'], (new Disposicion(libroDeEjemplo()))->paneles('sobrelomo'));
        lanza(InvalidArgumentException::class, fn () => $con->paneles('inexistente'));
    },

    'Cada pieza lleva solo su parte del dibujo' => function (): void {
        conCarpeta(function (string $dir): void {
            // El título sale en el <title> de todas las piezas, así que la portada se identifica por su subtítulo.
            Generador::escribir(libroDeEjemplo([
                'subtitulo' => 'SUBTITULO-X',
                'contratapa' => 'TEXTO-CONTRATAPA',
                'solapa_contratapa' => 'TEXTO-SOLAPA-C',
                'solapa_portada' => 'TEXTO-SOLAPA-P',
                'solapas_mm' => 90,
            ]), $dir);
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

    'Los libros de ejemplo se cargan' => function (): void {
        $ejemplos = glob(Rutas::ejemplos(dirname(__DIR__, 2)) . '/*.json') ?: [];
        verdadero(count($ejemplos) >= 2, 'faltan ejemplos');
        foreach ($ejemplos as $ruta) {
            Libro::desdeArchivo($ruta);
        }
    },

    'El esquema JSON del libro está al día y cubre los campos de los ejemplos' => function (): void {
        $esquema = EsquemaJson::construir();
        verdadero(EsquemaJson::texto() === file_get_contents(Rutas::esquema()), 'datos/esquema/libro.schema.json no está al día: corre php bin/esquema.php');
        igual(['titulo', 'autor'], $esquema['required']);
        $propiedades = array_keys(is_array($esquema['properties']) ? $esquema['properties'] : []);
        // Todo campo de la lista de libros (menos `id`, que sale del nombre del archivo, y los que van dentro de un objeto) está en el esquema.
        foreach (ColumnasDeLista::TEXTO as $columna) {
            verdadero(in_array($columna, $propiedades, true), "el esquema no tiene «{$columna}»");
        }
        foreach (['paginas', 'formato', 'sangrado_mm', 'solapas_mm', 'lomo_mm', 'grosor_hoja_mm', 'imagen_opacidad', 'colores', 'degradado', 'tema'] as $campo) {
            verdadero(in_array($campo, $propiedades, true), "el esquema no tiene «{$campo}»");
        }
        foreach (glob(Rutas::ejemplos(Rutas::raiz()) . '/*.json') ?: [] as $ruta) {
            $datos = json_decode((string) file_get_contents($ruta), true);
            verdadero(is_array($datos), $ruta);
            foreach (array_keys(is_array($datos) ? $datos : []) as $campo) {
                verdadero(in_array($campo, $propiedades, true), basename($ruta) . ": «{$campo}» no está en el esquema");
            }
        }
    },

    'El esquema acepta el formato con nombre en cualquier caja, como el lector' => function (): void {
        $patron = EsquemaJson::sinDistinguirMayusculas(['novela', 'a5', 'ebook']);
        foreach (['novela', 'Novela', 'NOVELA', 'a5', 'A5', 'eBook'] as $nombre) {
            verdadero(preg_match('/' . $patron . '/D', $nombre) === 1, "«{$nombre}» debe pasar el patrón");
            Libro::desdeArray('x', ['titulo' => 'T', 'autor' => 'A', 'formato' => $nombre, 'paginas' => 100]);
        }
        verdadero(preg_match('/' . $patron . '/D', 'folio') !== 1, '«folio» no es un formato');
    },
];
