<?php
declare(strict_types=1);

/*
 * Prueba el modo con IA contra la API real de Anthropic, con UNA sola pregunta sobre el cuento de
 * datos/estaticos/ejemplos/muestra.txt. Sirve para comprobar que la clave, el SDK y el modelo funcionan antes de
 * usar --ia con tus libros.
 *
 *   composer require anthropic-ai/sdk guzzlehttp/guzzle
 *   export ANTHROPIC_API_KEY=...
 *   php bin/probar-ia.php
 *
 * Hace una llamada de pocos cientos de tokens (céntimos). Sale con 0 si la respuesta la redactó el
 * modelo, y con 1 si no pudo (dice por qué). No muestra la clave.
 */

require __DIR__ . '/../src/cargar.php';

use ChatLibros\Chat\Dialogo;
use ChatLibros\Consola\Consola;
use ChatLibros\Ia\GeneradorClaude;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Rutas;

if (($motivo = GeneradorClaude::motivoNoDisponible()) !== null) {
    Consola::fallar("No se puede probar el modo con IA. $motivo");
}

$raiz = Rutas::raiz();
$ruta = $raiz . '/' . Rutas::LIBRO_DE_MUESTRA;
$generador = new GeneradorClaude();
$dialogo = new Dialogo(Biblioteca::conversadorDeRuta($raiz, $ruta), $generador);

$pregunta = '¿Qué decía el mensaje que recibió Tomás?';
echo 'Modelo: ', $generador->modelo(), "\nPregunta: $pregunta\n\n";
$inicio = microtime(true);
$respuesta = $dialogo->responder($pregunta);
printf("(%.1f s)\n", microtime(true) - $inicio);

if (isset($respuesta['aviso'])) {
    echo 'AVISO: ', $respuesta['aviso'], "\n";
}
echo "Modo: {$respuesta['modo']}\n\n{$respuesta['texto']}\n";
if ($respuesta['modo'] !== 'ia') {
    Consola::fallar("\nLa respuesta no la redactó el modelo (ver el aviso). Revisa la clave, la red y el modelo (ANTHROPIC_MODEL).");
}
echo "\nTodo en orden: la respuesta la redactó el modelo con los pasajes del libro.\n";
foreach ($respuesta['citas'] as $cita) {
    echo '  usó: [', $cita['capitulo'], "]\n";
}
