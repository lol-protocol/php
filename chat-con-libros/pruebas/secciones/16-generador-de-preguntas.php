<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: las preguntas que se arman del propio libro (src/Medicion/GeneradorDePreguntas.php,
 * bin/generar-preguntas.php) y las preguntas sin respuesta de bin/medir.php.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes (comprobar, carpeta_temporal, crear_arbol).
 */

use ChatLibros\Libros\Libro;
use ChatLibros\Medicion\Aciertos;
use ChatLibros\Medicion\GeneradorDePreguntas;
use ChatLibros\Texto\Idioma;

echo "Preguntas generadas del libro (GeneradorDePreguntas, bin/generar-preguntas.php)\n";
// Un libro de seis capítulos: cada uno con palabras que solo él tiene, y otras que están en todos.
$palabrasPropias = ['lighthouse' => 'beacon', 'harbour' => 'mooring', 'orchard' => 'cider', 'workshop' => 'anvil', 'meadow' => 'clover', 'chapel' => 'lantern'];
$texto = "Title: Seis\nLanguage: en\n";
$n = 0;
foreach ($palabrasPropias as $uno => $otro) {
    $n++;
    $texto .= "\n# Chapter $n\n\n";
    for ($i = 1; $i <= 6; $i++) {
        $texto .= "The old keeper walked slowly past the $uno{$i}x and watched the $otro{$i}y every evening. The quiet village rested while the keeper counted the $uno{$i}z again.\n\n";
    }
}
$libroGenerado = Libro::desdeTexto($texto);
$generador = new GeneradorDePreguntas($libroGenerado, 7);
$preguntas = $generador->conRespuesta(20);
comprobar('el generador da el número de preguntas pedido, cada una con su clave', count($preguntas) === 20 && !in_array(true, array_map(static fn (array $p): bool => $p['claves'] === [] || $p['pregunta'] === '', $preguntas), true));
$idiomaEn = Idioma::cargar('en');
$todasValidas = true;
foreach ($preguntas as $p) {
    $capitulos = Aciertos::capitulosCorrectos($libroGenerado, $p['claves'], $idiomaEn);
    $todasValidas = $todasValidas && $capitulos !== [] && count($capitulos) <= Aciertos::MAX_CAPITULOS_CORRECTOS
        && !str_contains(' ' . $p['pregunta'] . ' ', ' ' . $p['claves'][0] . ' ');
}
comprobar('cada pregunta generada es válida para medir.php (1 a 3 capítulos con la clave) y no trae la clave', $todasValidas);
comprobar('la misma semilla da las mismas preguntas y otra semilla, otras',
    (new GeneradorDePreguntas($libroGenerado, 7))->conRespuesta(20) === $preguntas && (new GeneradorDePreguntas($libroGenerado, 8))->conRespuesta(20) !== $preguntas);
comprobar('si el libro no da para tantas, devuelve las que hay', count($generador->conRespuesta(1000)) <= count($libroGenerado->pasajes));

$otroLibro = Libro::desdeTexto("Title: Otro\nLanguage: en\n\n# Uno\n\nThe lighthouse keeper watched the glacier crevasse and the volcano ashfall beyond the quarry.\n\nA submarine periscope surfaced beside the icebreaker.\n");
$sin = $generador->sinRespuesta($otroLibro, 10);
$ajenas = true;
foreach ($sin as $pregunta) {
    foreach (explode(' ', $pregunta) as $palabra) {
        $ajenas = $ajenas && preg_match('/\\b' . preg_quote($palabra, '/') . '\\b/i', $texto) !== 1;
    }
}
comprobar('las preguntas sin respuesta son de tres palabras que el libro no tiene', $sin !== [] && $ajenas && count(explode(' ', $sin[0])) === 3, implode(' | ', $sin));

$carpetaGen = carpeta_temporal('generador');
crear_arbol($carpetaGen, ['libro.txt' => $texto, 'otro.txt' => "Title: Otro\nLanguage: en\n\n# Uno\n\nThe glacier crevasse and the volcano ashfall beyond the quarry. A submarine periscope surfaced beside the icebreaker.\n"]);
$salida = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$raiz/bin/generar-preguntas.php") . ' ' . escapeshellarg("$carpetaGen/libro.txt") . ' --n=5 --semilla=3 --fuera=2 --de=' . escapeshellarg("$carpetaGen/otro.txt") . ' 2>&1');
$lineas = array_values(array_filter(explode("\n", rtrim($salida, "\n")), static fn (string $l): bool => !str_starts_with($l, '#')));
comprobar('bin/generar-preguntas.php escribe 5 con clave y 2 sin ella', count($lineas) === 7 && substr_count($salida, "\t") === 7 && str_ends_with($lineas[6], "\t"), $salida);
comprobar('bin/generar-preguntas.php sin libro explica el uso y sale con 2', str_contains((string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$raiz/bin/generar-preguntas.php") . ' 2>&1; echo codigo=$?'), 'codigo=2'));

file_put_contents("$carpetaGen/preguntas.tsv", $salida);
$medida = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$raiz/bin/medir.php") . ' ' . escapeshellarg("$carpetaGen/libro.txt") . ' ' . escapeshellarg("$carpetaGen/preguntas.tsv") . ' 2>&1');
comprobar('medir.php mide las generadas y cuenta aparte las que el libro no responde', str_contains($medida, 'En total, 5 preguntas válidas') && str_contains($medida, 'Preguntas que el libro no responde: el chat calla en 2 de 2'), $medida);

// Errores que ya pasaron: que no vuelvan
$cuentoZh = \ChatLibros\Libros\Libro::desdeArchivo(\ChatLibros\Rutas::raiz() . '/' . \ChatLibros\Rutas::EJEMPLOS . '/muestra-zh.txt');
$cuentoJa = \ChatLibros\Libros\Libro::desdeArchivo(\ChatLibros\Rutas::raiz() . '/' . \ChatLibros\Rutas::EJEMPLOS . '/muestra-ja.txt');
comprobar('en chino el ruido se suma de verdad, y hay preguntas sin respuesta (antes pedía palabras de cuatro letras)',
    (new GeneradorDePreguntas($cuentoZh, 1))->conRespuesta(5, 2) !== (new GeneradorDePreguntas($cuentoZh, 1))->conRespuesta(5, 0)
    && (new GeneradorDePreguntas($cuentoZh, 1))->sinRespuesta($cuentoJa, 2) !== []);
comprobar('una semilla cuyos 31 bits bajos son 0 también baraja',
    (new GeneradorDePreguntas($libroGenerado, 0x80000000))->conRespuesta(5) === (new GeneradorDePreguntas($libroGenerado, 0))->conRespuesta(5));
$libroNumerado = \ChatLibros\Libros\Libro::desdeTexto("Idioma: es\n\n# 12\n\nEl relojero abrió la tienda.");
comprobar('un capítulo titulado solo con un número cuenta como acierto', \ChatLibros\Medicion\Aciertos::capitulosCorrectos($libroNumerado, ['relojero'], \ChatLibros\Texto\Idioma::cargar('es')) === ['12']);
exec(PHP_BINARY . ' ' . escapeshellarg(\ChatLibros\Rutas::raiz() . '/bin/generar-preguntas.php') . ' ' . escapeshellarg(\ChatLibros\Rutas::raiz() . '/' . \ChatLibros\Rutas::LIBRO_DE_MUESTRA)
    . ' --n=2 --salida=/no/existe/x.tsv 2>&1', $salidaImposible, $codigoImposible);
comprobar('generar-preguntas.php no dice «Escribí» si no pudo escribir', $codigoImposible === 1 && $salidaImposible === ['No pude escribir /no/existe/x.tsv']);
$avisosDe = static fn (string $cuerpo): int => count(\ChatLibros\Libros\Gutenberg::convertir("*** START OF THE PROJECT GUTENBERG EBOOK X ***\n\nCHAPTER I\n\n$cuerpo\n\n*** END OF THE PROJECT GUTENBERG EBOOK X ***")['avisos']);
comprobar('Gutenberg avisa de un párrafo que se leería como metadato en cualquier idioma, con o sin acento', $avisosDe("Titre: autre chose\n\nHola.") === 1 && $avisosDe("Título: otro\n\nHola.") === 1);
comprobar('y no avisa si ya hay texto delante, porque ahí se lee como texto', $avisosDe("Hola.\n\nTítulo: otro") === 0);

// El despliegue, con un ssh y un rsync de mentira que solo anotan lo que se les pide
$carpetaVps = carpeta_temporal('vps');
mkdir("$carpetaVps/despliegue");
mkdir("$carpetaVps/falsos");
copy(\ChatLibros\Rutas::raiz() . '/despliegue/desplegar-vps.sh', "$carpetaVps/despliegue/desplegar-vps.sh");
file_put_contents("$carpetaVps/.env", "VPS_USUARIO=u\nVPS_HOST=h\nVPS_PUERTO=22\nVPS_RUTA=/srv/chat/\n");
foreach (['ssh', 'rsync'] as $falso) {
    file_put_contents("$carpetaVps/falsos/$falso", "#!/bin/sh\necho \"$falso \$*\"\n");
    chmod("$carpetaVps/falsos/$falso", 0755);
}
$ordenesVps = (string) shell_exec('PATH=' . escapeshellarg("$carpetaVps/falsos") . ':$PATH bash ' . escapeshellarg("$carpetaVps/despliegue/desplegar-vps.sh") . ' --aplicar 2>&1');
comprobar('desplegar-vps.sh: con «/» al final de VPS_RUTA, el respaldo queda al lado de la carpeta y no dentro',
    str_contains($ordenesVps, "'/srv/chat.respaldo-") && !str_contains($ordenesVps, '/srv/chat/.respaldo-'), $ordenesVps);
