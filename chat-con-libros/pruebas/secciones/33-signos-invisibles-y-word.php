<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: los signos que no se ven y parten palabras, las letras unidas y de ancho completo, los títulos de
 * un Word que en realidad son capítulos, las comillas dentro de un diálogo y las barras finales de VPS_RUTA.
 */

use ChatLibros\Estilo\RayasDeDialogo;
use ChatLibros\Libros\DocumentoATexto;
use ChatLibros\Libros\Libro;
use ChatLibros\Libros\TextoDeXhtml;
use ChatLibros\Libros\TextoPlano;
use ChatLibros\Rutas;
use ChatLibros\Texto\Cjk;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Plegado;
use ChatLibros\Texto\Sinonimos;

echo "Signos invisibles, Word y diálogos\n";

$conInvisibles = Libro::desdeTexto("\u{FEFF}Título: X\n\n# Uno\n\nEl ca\u{AD}mi\u{AD}no y Tomás lo re\u{200B}corrió.\n\n\u{FEFF}# Dos\n\nFin.\n");
comprobar('un guion opcional, un espacio de ancho cero o una marca de inicio en medio no parten palabras ni esconden un capítulo',
    $conInvisibles->titulo === 'X' && $conInvisibles->pasajes === [
        ['capitulo' => 'Uno', 'texto' => 'El camino y Tomás lo recorrió.'], ['capitulo' => 'Dos', 'texto' => 'Fin.'],
    ] && TextoDeXhtml::limpiar("ca\u{AD}mi\u{200B}no") === 'camino', json_encode($conInvisibles->pasajes, JSON_UNESCAPED_UNICODE) ?: '');
comprobar('«ﬁn» se encuentra al buscar «fin», y «ＡＢ１» al buscar «ab1»', Plegado::plegar('ﬁn oﬃcio') === 'fin officio' && Plegado::plegar('ＡＢ１') === 'ab1');
comprobar('los ideogramas de la extensión G también son chinos', Cjk::esCjk(0x30EDE));
comprobar('los sinónimos se separan también con «，» y «、»', in_array('鐘', Sinonimos::desdeTexto("錶，鐘、鈴\n", Idioma::cargar('zh'))->expandir(['錶']), true));

/** @param list<array{string,string}> $parrafos clase y texto */
$deWord = static fn (array $parrafos, string $titulo = ''): Libro => TextoPlano::leer(DocumentoATexto::armar(
    array_map(static fn (array $p): array => ['clase' => $p[0], 'texto' => $p[1]], $parrafos), $titulo, 'Ana', 'mi-libro.docx'));
$capitulosDeWord = static fn (Libro $l): array => array_column($l->pasajes, 'capitulo');
$propuesto = $deWord([['capitulo', 'Capítulo 1: La tienda'], ['texto', 'Abrió.'], ['capitulo', 'Capítulo 2'], ['texto', 'Lloró.']], 'Capítulo 1: La tienda');
comprobar('Word: si el título del documento es «Capítulo 1: …», no se pierde el primer capítulo',
    $propuesto->titulo === 'Mi libro' && $capitulosDeWord($propuesto) === ['Capítulo 1: La tienda', 'Capítulo 2'], $propuesto->titulo);
comprobar('Word: «Capítulo 2» con el estilo del título del libro es un capítulo; «Chapter House Dune» sigue siendo el título',
    $capitulosDeWord($deWord([['titulo', 'Capítulo 1'], ['texto', 'Uno.'], ['titulo', 'Capítulo 2'], ['texto', 'Dos.']])) === ['Capítulo 1', 'Capítulo 2']
    && $deWord([['titulo', 'Chapter House Dune'], ['texto', 'One.']])->titulo === 'Chapter House Dune');
$largo = trim(str_repeat('Era una tarde larga. ', 60));
comprobar('Word: un capítulo entero con estilo de encabezado es texto, no un título', in_array($largo, array_column($deWord([['capitulo', $largo], ['texto', 'Fin.']])->pasajes, 'texto'), true));

$dialogosConComillas = array_map(RayasDeDialogo::aComillas(...), ['— Es un «no» —respondió Sancho—.', '—«Vamos» —dijo Pedro.', '—Sí —dijo Ana. —Y tú también.']);
comprobar('al pasar un diálogo a comillas no se pierde la de una palabra citada, ni queda una raya suelta', $dialogosConComillas === [
    'Sancho respondió: «Es un «no»»', 'Pedro dijo: «Vamos»', 'Ana dijo: «Sí. Y tú también.»',
], implode(' | ', $dialogosConComillas));

$carpetaBarras = carpeta_temporal('vps-barras');
mkdir("$carpetaBarras/despliegue");
mkdir("$carpetaBarras/falsos");
copy(Rutas::raiz() . '/despliegue/desplegar-vps.sh', "$carpetaBarras/despliegue/desplegar-vps.sh");
foreach (['ssh', 'rsync'] as $falso) {
    file_put_contents("$carpetaBarras/falsos/$falso", "#!/bin/sh\necho \"$falso \$*\"\n");
    chmod("$carpetaBarras/falsos/$falso", 0755);
}
$desplegarEn = static function (string $ruta) use ($carpetaBarras): string {
    file_put_contents("$carpetaBarras/.env", "VPS_USUARIO=u\nVPS_HOST=h\nVPS_PUERTO=22\nVPS_RUTA=$ruta\n");
    return (string) shell_exec('PATH=' . escapeshellarg("$carpetaBarras/falsos") . ':$PATH bash ' . escapeshellarg("$carpetaBarras/despliegue/desplegar-vps.sh") . ' --aplicar 2>&1');
};
comprobar('desplegar-vps.sh: con varias barras al final, el respaldo queda fuera de la carpeta, y «//» no es una ruta',
    str_contains($desplegarEn('/srv/chat//'), "'/srv/chat.respaldo-") && str_contains($desplegarEn('//'), 'debe ser una carpeta propia'));
