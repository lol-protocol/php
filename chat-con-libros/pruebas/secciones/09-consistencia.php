<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: el código fuente y las tablas de PHP y Java.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes (comprobar, carpeta_temporal, crear_arbol).
 */

use ChatLibros\Chat\Conversador;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Normalizador;

echo "Consistencia: el código fuente y las tablas de PHP y Java\n";
// PHP lee como parte del nombre de una variable cualquier byte no ASCII que le sigue: "$titulo»" es la variable «titulo»»,
// vacía, con un aviso. Se escribe «{$titulo}». Ya pasó tres veces.
$mal = [];
if (!function_exists('token_get_all')) {
    comprobar('la extensión tokenizer está (hace falta para revisar el código fuente)', false);
} else {
    $archivosPhp = array_merge(glob("$raiz/src/*.php") ?: [], glob("$raiz/src/*/*.php") ?: [], glob("$raiz/bin/*.php") ?: [], glob("$raiz/web/*.php") ?: [], glob("$raiz/pruebas/*.php") ?: []);
    foreach ($archivosPhp as $archivoPhp) {
        foreach (token_get_all((string) file_get_contents($archivoPhp)) as $ficha) {
            if (is_array($ficha) && $ficha[0] === T_VARIABLE && preg_match('/[\x80-\xff]/', $ficha[1])) {
                $mal[] = basename($archivoPhp) . ':' . $ficha[2] . ' ' . $ficha[1];
            }
        }
    }
    comprobar('ninguna variable lleva una letra no ASCII pegada (el error de «$titulo»); se escribe «{$titulo}»', $mal === [] && count($archivosPhp) > 10, implode(', ', $mal));
}

// Una cifra de pruebas escrita a mano en un documento se desactualiza al agregar una prueba (pasó: el README decía 181 con 186).
$conCifra = [];
foreach (array_merge(["$raiz/README.md"], glob("$raiz/docs/*.mmd") ?: []) as $documento) {
    if (preg_match('/\b\d+ pruebas\b/u', (string) file_get_contents($documento), $cifra)) {
        $conCifra[] = basename($documento) . ': «' . $cifra[0] . '»';
    }
}
comprobar('el README y los diagramas no llevan cifras de pruebas escritas a mano (se desactualizan)', $conCifra === [], implode(', ', $conCifra));

// Las palabras vacías, las terminaciones y los acentos ya no están escritos en el código de PHP ni en el de Java: los dos
// leen los mismos archivos (datos/estaticos/idiomas/*.tsv y datos/estaticos/plegado.tsv), así que no se pueden desincronizar.
$fuentesIdioma = (string) file_get_contents("$raiz/java/src/chatlibros/Normalizador.java") . (string) file_get_contents("$raiz/java/src/chatlibros/Idioma.java")
    . (string) file_get_contents("$raiz/src/Texto/Normalizador.php") . (string) file_get_contents("$raiz/src/Texto/Idioma.php");
comprobar('ni PHP ni Java llevan palabras vacías, terminaciones ni tablas de acentos escritas en el código: salen de datos/', preg_match('/\b(VACIAS|SUFIJOS|ACENTOS|ORIGEN|DESTINO)\b\s*=/', $fuentesIdioma) !== 1);
comprobar('los dos leen datos/estaticos/plegado.tsv y datos/estaticos/idiomas/', str_contains((string) file_get_contents("$raiz/src/Texto/Plegado.php"), "datoEstatico('plegado.tsv')") && str_contains((string) file_get_contents("$raiz/java/src/chatlibros/Plegado.java"), '"plegado.tsv"')
    && str_contains((string) file_get_contents("$raiz/src/Texto/Idioma.php"), '"idiomas/$codigo.tsv"') && str_contains((string) file_get_contents("$raiz/java/src/chatlibros/Idioma.java"), '"idiomas"'));
preg_match('/double UMBRAL = ([0-9.]+);/', (string) file_get_contents("$raiz/java/src/chatlibros/Conversador.java"), $umbralJava);
preg_match('/int MAX_CITAS = (\d+);/', (string) file_get_contents("$raiz/java/src/chatlibros/Conversador.java"), $citasJava);
comprobar('el umbral y el máximo de citas de PHP y de Java son los mismos', (float) ($umbralJava[1] ?? -1) === Conversador::UMBRAL && (int) ($citasJava[1] ?? -1) === Conversador::MAX_CITAS);

$numeros = array_map(static fn (string $seccion): string => substr(basename($seccion), 0, 2), glob("$raiz/pruebas/secciones/*.php") ?: []);
comprobar('cada sección de pruebas tiene su propio número', $numeros === array_values(array_unique($numeros)), implode(' ', array_diff_assoc($numeros, array_unique($numeros))));

// Si una clase que decide el texto de un PDF no está en Pdf::FUENTES, al cambiarla se seguirían usando las copias viejas.
$fuentesDePdf = array_map(basename(...), (new \ReflectionClassConstant(\ChatLibros\Libros\Pdf::class, 'FUENTES'))->getValue());
comprobar('las copias de un PDF dejan de valer si cambian las líneas o las etiquetas', array_diff(['Lineas.php', 'EtiquetasDeLibro.php', 'Pdf.php'], $fuentesDePdf) === []);
