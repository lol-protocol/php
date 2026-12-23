<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: la caché de términos de los libros largos.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes (comprobar, carpeta_temporal, crear_arbol).
 */

use ChatLibros\Busqueda\AjustesDeBusqueda;
use ChatLibros\Busqueda\CacheDeTerminos;
use ChatLibros\Busqueda\Indice;
use ChatLibros\Busqueda\IndiceCompacto;
use ChatLibros\Chat\Conversador;
use ChatLibros\Libros\Libro;
use ChatLibros\Texto\Idioma;

echo "CacheDeTerminos (los índices de un libro largo, guardados entre pedidos de la web)\n";
$cacheCarpeta = carpeta_temporal('cache') . '/copias';
$cache = new CacheDeTerminos($cacheCarpeta);
$largoCache = libro_largo_sintetico('es')['libro'];
$preguntaCache = '¿Qué había en el molino?';
$sinCache = new Conversador($largoCache);
$primera = new Conversador($largoCache, null, null, null, null, $cache);
$copias = glob("$cacheCarpeta/*.copia") ?: [];
comprobar('un libro largo guarda una copia, con permisos que solo deja escribir a su dueño',
    count($copias) === 1 && (fileperms($cacheCarpeta) & 0022) === 0);
$segunda = new Conversador($largoCache, null, null, null, null, $cache);
comprobar('con la copia, el conversador responde y presenta lo mismo que sin ella',
    $segunda->responder($preguntaCache) === $sinCache->responder($preguntaCache)
    && $primera->responder($preguntaCache) === $sinCache->responder($preguntaCache)
    && $segunda->responder('de qué trata el libro') === $sinCache->responder('de qué trata el libro') && count(glob("$cacheCarpeta/*.copia") ?: []) === 1);
$copiaBuena = (string) file_get_contents($copias[0]);
file_put_contents($copias[0], '{"temas": 1}');
$tercera = new Conversador($largoCache, null, null, null, null, $cache);
comprobar('una copia dañada se ignora, se vuelve a calcular y se reemplaza por una buena',
    $tercera->responder($preguntaCache) === $sinCache->responder($preguntaCache)
    && (string) file_get_contents($copias[0]) === $copiaBuena);
$claveCache = basename($copias[0], '.copia');
$unidadesCache = intdiv(json_decode((string) strtok($copiaBuena, "\n"), true)['largos'][5], 8);
comprobar('la copia se lee solo si tiene los pasajes que se esperan', $cache->leer($claveCache, $unidadesCache) !== null && $cache->leer($claveCache, $unidadesCache + 1) === null);
$danadas = ['cortada' => substr($copiaBuena, 0, -100), 'con un byte cambiado' => substr_replace($copiaBuena, chr(ord($copiaBuena[-9]) ^ 1), -9, 1), 'vacía' => '', 'sin secciones' => strtok($copiaBuena, "\n") . "\n"];
foreach ($danadas as $como => $contenido) {
    file_put_contents($copias[0], $contenido);
    comprobar("una copia $como no se usa", $cache->leer($claveCache, $unidadesCache) === null);
}
file_put_contents($copias[0], $copiaBuena);
$otrosPasajes = $largoCache->pasajes;
$otrosPasajes[0]['texto'] .= ' Un cambio.';
comprobar('otro texto no reutiliza la copia: usa otra clave',
    $cache->clave(Idioma::cargar('es'), AjustesDeBusqueda::largo(), $largoCache->pasajes) !== $cache->clave(Idioma::cargar('es'), AjustesDeBusqueda::largo(), $otrosPasajes)
    && $cache->clave(Idioma::cargar('es'), AjustesDeBusqueda::largo(), $largoCache->pasajes) !== $cache->clave(Idioma::cargar('es'), AjustesDeBusqueda::parrafos(), $largoCache->pasajes)
    && $cache->clave(Idioma::cargar('es'), AjustesDeBusqueda::largo(), $largoCache->pasajes) !== $cache->clave(Idioma::cargar('en'), AjustesDeBusqueda::largo(), $largoCache->pasajes));
new Conversador(Libro::desdeArchivo("$raiz/datos/estaticos/ejemplos/muestra.txt"), null, null, null, null, $cache);
comprobar('un libro corto no guarda nada (no vale la pena)', count(glob("$cacheCarpeta/*.copia") ?: []) === 1);
chmod($cacheCarpeta, 0777);
clearstatcache();
file_put_contents($copias[0], '{"temas": 1}');
$insegura = new Conversador($largoCache, null, null, null, null, $cache);
comprobar('una carpeta que otras cuentas pueden escribir no se usa: ni se lee ni se escribe',
    $insegura->responder($preguntaCache) === $sinCache->responder($preguntaCache)
    && (string) file_get_contents($copias[0]) === '{"temas": 1}');
chmod($cacheCarpeta, 0700);
clearstatcache();
for ($i = 0; $i < CacheDeTerminos::MAX_COPIAS + 4; $i++) {
    $cache->guardar(hash('sha256', "otra-$i"), ['temas' => [], 'indice' => new Indice([]), 'texto' => null]);
}
comprobar('guarda como máximo ' . CacheDeTerminos::MAX_COPIAS . ' copias', count(glob("$cacheCarpeta/*.copia") ?: []) === CacheDeTerminos::MAX_COPIAS, (string) count(glob("$cacheCarpeta/*.copia") ?: []));
$fuentesQueFaltan = array_filter(CacheDeTerminos::FUENTES, static fn (string $f): bool => !is_file(\ChatLibros\Rutas::raiz() . "/$f"));
comprobar('la clave de la copia cuenta todo el código que saca los términos, y esos archivos existen', $fuentesQueFaltan === []
    && array_diff(['src/Texto/Raiz.php', 'src/Texto/Cjk.php', 'src/Busqueda/PreparadorDeTerminos.php', 'src/Busqueda/IndiceCompacto.php'], CacheDeTerminos::FUENTES) === []);

$compacto = IndiceCompacto::armar([['b', 'a', 'b'], [], ['10', 'ñu', 'a']]);
comprobar('IndiceCompacto: da los pasajes de cada término y los términos de cada pasaje, también de uno vacío y de un número',
    $compacto->posteoDe('b') === [0 => 2] && $compacto->posteoDe('a') === [0 => 1, 2 => 1] && $compacto->posteoDe('10') === [2 => 1] && $compacto->posteoDe('ñu') === [2 => 1]
    && $compacto->posteoDe('c') === [] && $compacto->posteoDe('') === []
    && $compacto->terminosDe(0) === ['b', 'a', 'b'] && $compacto->terminosDe(1) === [] && $compacto->terminosDe(2) === ['10', 'ñu', 'a'] && $compacto->largos() === [3, 0, 3]);
$vuelta = IndiceCompacto::desdeSecciones($compacto->secciones(), 3);
comprobar('IndiceCompacto: guardado y leído, es el mismo; con otro número de pasajes, no se acepta',
    $vuelta !== null && $vuelta->normas() === $compacto->normas() && $vuelta->posteoDe('a') === $compacto->posteoDe('a') && IndiceCompacto::desdeSecciones($compacto->secciones(), 2) === null);
comprobar('un índice sin pasajes no falla', (new Indice([]))->buscar(['a'], 3) === [] && (new Indice([]))->buscarBm25(['a'], 3) === []);
