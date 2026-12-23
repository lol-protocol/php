<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: la caché de términos de los libros largos.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes (comprobar, carpeta_temporal, crear_arbol).
 */

use ChatLibros\Busqueda\AjustesDeBusqueda;
use ChatLibros\Busqueda\CacheDeTerminos;
use ChatLibros\Chat\Conversador;
use ChatLibros\Libros\Libro;
use ChatLibros\Texto\Idioma;

echo "CacheDeTerminos (los términos de un libro largo, guardados entre pedidos de la web)\n";
$cacheCarpeta = carpeta_temporal('cache') . '/copias';
$cache = new CacheDeTerminos($cacheCarpeta);
$largoCache = libro_largo_sintetico('es')['libro'];
$preguntaCache = '¿Qué había en el molino?';
$sinCache = new Conversador($largoCache);
$primera = new Conversador($largoCache, null, null, null, null, $cache);
$copias = glob("$cacheCarpeta/*.json") ?: [];
comprobar('un libro largo guarda una copia, con permisos que solo deja escribir a su dueño',
    count($copias) === 1 && (fileperms($cacheCarpeta) & 0022) === 0);
$segunda = new Conversador($largoCache, null, null, null, null, $cache);
comprobar('con la copia, el conversador responde y presenta lo mismo que sin ella',
    $segunda->responder($preguntaCache) === $sinCache->responder($preguntaCache)
    && $primera->responder($preguntaCache) === $sinCache->responder($preguntaCache)
    && $segunda->responder('de qué trata el libro') === $sinCache->responder('de qué trata el libro') && count(glob("$cacheCarpeta/*.json") ?: []) === 1);
file_put_contents($copias[0], '{"temas": 1}');
$tercera = new Conversador($largoCache, null, null, null, null, $cache);
comprobar('una copia dañada se ignora, se vuelve a calcular y se reemplaza por una buena',
    $tercera->responder($preguntaCache) === $sinCache->responder($preguntaCache)
    && is_array(json_decode((string) file_get_contents($copias[0]), true)) && isset(json_decode((string) file_get_contents($copias[0]), true)['indice']));
$otrosPasajes = $largoCache->pasajes;
$otrosPasajes[0]['texto'] .= ' Un cambio.';
comprobar('otro texto no reutiliza la copia: usa otra clave',
    $cache->clave(Idioma::cargar('es'), AjustesDeBusqueda::largo(), $largoCache->pasajes) !== $cache->clave(Idioma::cargar('es'), AjustesDeBusqueda::largo(), $otrosPasajes)
    && $cache->clave(Idioma::cargar('es'), AjustesDeBusqueda::largo(), $largoCache->pasajes) !== $cache->clave(Idioma::cargar('es'), AjustesDeBusqueda::parrafos(), $largoCache->pasajes)
    && $cache->clave(Idioma::cargar('es'), AjustesDeBusqueda::largo(), $largoCache->pasajes) !== $cache->clave(Idioma::cargar('en'), AjustesDeBusqueda::largo(), $largoCache->pasajes));
new Conversador(Libro::desdeArchivo("$raiz/datos/estaticos/ejemplos/muestra.txt"), null, null, null, null, $cache);
comprobar('un libro corto no guarda nada (no vale la pena)', count(glob("$cacheCarpeta/*.json") ?: []) === 1);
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
    $cache->guardar(hash('sha256', "otra-$i"), ['temas' => [], 'texto' => [], 'indice' => []]);
}
comprobar('guarda como máximo ' . CacheDeTerminos::MAX_COPIAS . ' copias', count(glob("$cacheCarpeta/*.json") ?: []) === CacheDeTerminos::MAX_COPIAS, (string) count(glob("$cacheCarpeta/*.json") ?: []));
$fuentesQueFaltan = array_filter(CacheDeTerminos::FUENTES, static fn (string $f): bool => !is_file(\ChatLibros\Rutas::raiz() . "/$f"));
comprobar('la clave de la copia cuenta todo el código que saca los términos, y esos archivos existen', $fuentesQueFaltan === []
    && array_diff(['src/Texto/Raiz.php', 'src/Texto/Cjk.php', 'src/Busqueda/PreparadorDeTerminos.php'], CacheDeTerminos::FUENTES) === []);
