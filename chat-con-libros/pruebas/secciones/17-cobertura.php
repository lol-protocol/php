<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: el reordenamiento por cobertura de la búsqueda de libro largo (Indice::reordenarPorCobertura).
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes.
 */

use ChatLibros\Busqueda\Indice;
use ChatLibros\Chat\Conversador;
use ChatLibros\Libros\Libro;

echo "Reordenamiento por cobertura (libro largo)\n";
$indiceCob = new Indice([
    ['alfa', 'alfa', 'alfa', 'alfa', 'alfa', 'beta', 'beta'], // 0: repite dos palabras de la pregunta, no trae la tercera
    ['alfa', 'beta', 'gamma', 'uno', 'dos', 'tres', 'cuatro'], // 1: trae las tres, una vez cada una, entre otras palabras
    ['otro', 'otro', 'distinto'],
    ['mas', 'cosas', 'sueltas'],
]);
$consulta = ['alfa', 'beta', 'gamma'];
$porCoseno = $indiceCob->buscar($consulta, 4);
comprobar('sin reordenar, el pasaje que repite dos palabras y no trae la tercera le gana al que trae las tres', $porCoseno[0]['pasaje'] === 0, json_encode($porCoseno) ?: '');
$porCobertura = $indiceCob->reordenarPorCobertura($porCoseno, $consulta, 4.0);
comprobar('reordenado por cobertura, gana el pasaje que trae todas las palabras', $porCobertura[0]['pasaje'] === 1, json_encode($porCobertura) ?: '');
comprobar('el reordenamiento conserva todos los resultados y sube el puntaje, no lo baja', count($porCobertura) === 4 && $porCobertura[0]['puntaje'] >= $porCoseno[1]['puntaje']);
comprobar('con peso 0 o sin términos conocidos, no cambia nada', $indiceCob->reordenarPorCobertura($porCoseno, $consulta, 0.0) === $porCoseno && $indiceCob->reordenarPorCobertura($porCoseno, ['desconocida'], 4.0) === $porCoseno);
comprobar('los empates se resuelven por el número de pasaje', array_column($indiceCob->reordenarPorCobertura([['pasaje' => 3, 'puntaje' => 0.0], ['pasaje' => 2, 'puntaje' => 0.0]], $consulta, 4.0), 'pasaje') === [2, 3]);

echo "Palabras de la pregunta que el libro conoce (Indice::fraccionConocida)\n";
comprobar('si el libro conoce una de cuatro palabras, la fracción es 0,25', abs($indiceCob->fraccionConocida([['alfa'], ['zeta'], ['eta'], ['teta']]) - 0.25) < 1e-9);
comprobar('una palabra cuenta como conocida si el libro tiene algún sinónimo suyo', $indiceCob->fraccionConocida([['zeta', 'beta'], ['eta']]) === 0.5);
comprobar('sin palabras no hay nada que desconocer: 1', $indiceCob->fraccionConocida([]) === 1.0);

echo "Palabras que el libro solo dice de paso (Indice::presenciaMaxima)\n";
comprobar('la palabra más presente manda: alfa está en 2 de 4 pasajes', $indiceCob->presenciaMaxima([['otro'], ['alfa'], ['zeta']]) === 0.5);
comprobar('una palabra y su sinónimo suman sus pasajes, sin contar dos veces el mismo', $indiceCob->presenciaMaxima([['alfa', 'gamma', 'otro']]) === 0.75);
comprobar('sin palabras conocidas la presencia es 0', $indiceCob->presenciaMaxima([['zeta']]) === 0.0 && $indiceCob->presenciaMaxima([]) === 0.0);
/** Un libro donde el barco sale siempre y la capital una sola vez. */
$delBarco = static fn (int $pasajes): Conversador => new Conversador(new Libro('El barco', 'N. N.', array_map(
    static fn (int $i): array => ['capitulo' => 'Capítulo I', 'texto' => $i === 7 ? 'Llegaron a la capital de noche.' : "El barco siguió la costa hasta el faro $i."],
    range(1, $pasajes),
), [], 'es'));
$barcoLargo = $delBarco(600);
comprobar('calla si conoce la mitad de las palabras y la que conoce sale una vez en 600 pasajes', $barcoLargo->pasajesPara('¿Cuál es la capital de Francia?') === []);
comprobar('cita si la palabra conocida es tema del libro, aunque no conozca la otra', $barcoLargo->pasajesPara('¿Naufragó el barco?') !== []);
comprobar('cita si conoce todas las palabras, aunque salgan una sola vez', $barcoLargo->pasajesPara('¿Qué pasó en la capital?') !== [] && $barcoLargo->pasajesPara('¿Llegaron a la capital de noche?') !== []);
comprobar('en un libro corto una sola aparición basta para citar', $delBarco(400)->pasajesPara('¿Cuál es la capital de Francia?') !== []);

echo "Reordenamiento por proximidad (libro largo)\n";
$indiceProx = new Indice([
    ['alfa', 'uno', 'dos', 'tres', 'cuatro', 'beta'], // 0: las dos palabras, lejos una de la otra
    ['alfa', 'beta', 'uno', 'dos', 'tres', 'cuatro'], // 1: las mismas palabras, pegadas
    ['alfa', 'uno', 'dos', 'tres', 'cuatro', 'cinco'], // 2: una sola palabra de la pregunta
]);
$consultaProx = ['alfa', 'beta'];
$porCosenoProx = $indiceProx->buscar($consultaProx, 3);
comprobar('sin reordenar, empatan y gana el primer pasaje (el de las palabras lejos)', $porCosenoProx[0]['pasaje'] === 0, json_encode($porCosenoProx) ?: '');
$porProximidad = $indiceProx->reordenarPorProximidad($porCosenoProx, $consultaProx, 3.0);
comprobar('por proximidad, gana el pasaje con las palabras pegadas', $porProximidad[0]['pasaje'] === 1 && $porProximidad[1]['pasaje'] === 0, json_encode($porProximidad) ?: '');
comprobar('un pasaje con una sola palabra de la pregunta conserva su puntaje', abs(array_column($porProximidad, 'puntaje', 'pasaje')[2] - array_column($porCosenoProx, 'puntaje', 'pasaje')[2]) < 1e-12);
comprobar('con peso 0 no cambia nada', $indiceProx->reordenarPorProximidad($porCosenoProx, $consultaProx, 0.0) === $porCosenoProx);
comprobar('una palabra repetida no cuenta como dos: el tramo es el de las palabras distintas', array_column((new Indice([['alfa', 'alfa', 'alfa', 'beta'], ['alfa', 'x', 'x', 'beta']]))->reordenarPorProximidad([['pasaje' => 0, 'puntaje' => 1.0], ['pasaje' => 1, 'puntaje' => 1.0]], $consultaProx, 1.0), 'pasaje') === [0, 1]);

echo "Voto del capítulo (libro largo)\n";
$pasajesVoto = [
    ['alfa', 'x1'], ['alfa', 'y1'], ['alfa', 'z1'], ['alfa', 'w1'], // capítulo A: cuatro pasajes con una de las dos palabras
    ['alfa', 'beta', 'b1', 'b2', 'b3', 'b4', 'b5', 'b6', 'b7', 'b8'], // capítulo B: un solo pasaje, con las dos palabras
    ['otro', 'tema'], ['mas', 'cosas'],
];
$unidadesVoto = [];
foreach ($pasajesVoto as $i => $terminos) {
    $unidadesVoto[] = ['capitulo' => $i < 4 ? 'A' : ($i === 4 ? 'B' : 'C'), 'texto' => implode(' ', $terminos)];
}
$indiceVoto = new Indice($pasajesVoto);
$citasVoto = (new ChatLibros\Busqueda\BuscadorDePasajes($indiceVoto, $indiceVoto, $unidadesVoto, 0.1, 5))->buscar(['alfa', 'beta'], 2);
comprobar('gana el capítulo del mejor pasaje, no el que reúne más pasajes (sumando, ganaría A)', ($citasVoto[0]['capitulo'] ?? '') === 'B' && ($citasVoto[1]['capitulo'] ?? '') === 'A', json_encode($citasVoto) ?: '');

echo "BM25 (Indice::buscarBm25)\n";
$indiceBm = new Indice([
    ['alfa', 'alfa', 'alfa', 'alfa', 'alfa', 'x', 'y'],
    ['alfa', 'beta', 'x', 'y'],
    ['otro', 'distinto'],
    ['alfa', 'beta', 'x', 'y', 'z', 'w', 'u', 'v', 'q', 'r', 's', 't'],
]);
$porBm25 = $indiceBm->buscarBm25(['alfa', 'beta'], 10);
comprobar('BM25 deja solo los pasajes con alguna palabra de la consulta', count($porBm25) === 3 && !in_array(2, array_column($porBm25, 'pasaje'), true), json_encode($porBm25) ?: '');
comprobar('BM25 satura la frecuencia: el pasaje corto con las dos palabras le gana al que repite una cinco veces', $porBm25[0]['pasaje'] === 1, json_encode($porBm25) ?: '');
comprobar('BM25 pesa la longitud: con las mismas palabras, el pasaje corto le gana al largo', array_search(1, array_column($porBm25, 'pasaje'), true) < array_search(3, array_column($porBm25, 'pasaje'), true));
comprobar('BM25 sin palabras conocidas no da nada, y repetir la consulta no suma dos veces', $indiceBm->buscarBm25(['nada'], 5) === [] && $indiceBm->buscarBm25(['alfa', 'alfa'], 5) === $indiceBm->buscarBm25(['alfa'], 5));

echo "Búsqueda por párrafos (BuscadorDePasajes)\n";
$pasajesPar = [
    ['alfa', 'x'], // corto, con una palabra: el coseno lo pone primero
    ['alfa', 'beta', 'p1', 'p2', 'p3', 'p4'], // trae las dos palabras
    ['otro', 'tema'], ['mas', 'cosas'],
];
$unidadesPar = array_map(static fn (array $t, int $i): array => ['capitulo' => 'C' . $i, 'texto' => implode(' ', $t)], $pasajesPar, array_keys($pasajesPar));
$indicePar = new Indice($pasajesPar);
$porBm25Par = (new ChatLibros\Busqueda\BuscadorDePasajes($indicePar, null, $unidadesPar, 0.1, 5))->buscar(['alfa', 'beta'], 2);
$cosenos = array_column($indicePar->buscar(['alfa', 'beta'], 4), 'puntaje', 'pasaje');
comprobar('por párrafos, gana el pasaje que trae las dos palabras', ($porBm25Par[0]['capitulo'] ?? '') === 'C1' && ($porBm25Par[1]['capitulo'] ?? '') === 'C0', json_encode($porBm25Par) ?: '');
comprobar('por párrafos, el puntaje que se cita es el coseno, y solo pasan el umbral y el máximo',
    count($porBm25Par) === 2 && $porBm25Par[0]['puntaje'] === $cosenos[1] && $porBm25Par[1]['puntaje'] === $cosenos[0]
    && count((new ChatLibros\Busqueda\BuscadorDePasajes($indicePar, null, $unidadesPar, 0.1, 5))->buscar(['alfa', 'beta'], 1)) === 1
    && count((new ChatLibros\Busqueda\BuscadorDePasajes($indicePar, null, $unidadesPar, 0.5, 5))->buscar(['alfa', 'beta'], 2)) === 1);
comprobar('por párrafos, una pregunta sin palabras del libro no cita nada', (new ChatLibros\Busqueda\BuscadorDePasajes($indicePar, null, $unidadesPar, 0.1, 5))->buscar(['zzz'], 2) === []);

echo "Una idea, un voto (sinónimos)\n";
$indiceIdeas = new Indice([['boda', 'enlace', 'x', 'y'], ['boda', 'carta', 'x', 'y'], ['carta', 'x', 'y', 'z'], ['otro', 'x', 'y', 'z']]);
$ideas = [['boda', 'enlace'], ['carta']];
comprobar('una palabra y su sinónimo son una sola idea: gana el pasaje con las dos ideas, no el que trae los dos sinónimos',
    $indiceIdeas->reordenarPorCobertura($indiceIdeas->buscarBm25($ideas, 4), $ideas, 4.0)[0]['pasaje'] === 1
    && $indiceIdeas->reordenarPorProximidad([['pasaje' => 0, 'puntaje' => 1.0]], $ideas, 3.0)[0]['puntaje'] === 1.0);
comprobar('un sinónimo basta para cubrir su idea', $indiceIdeas->reordenarPorCobertura([['pasaje' => 0, 'puntaje' => 1.0]], [['enlace', 'boda']], 4.0)[0]['puntaje'] === 5.0);
$indiceNumeros = new Indice([['10', 'x'], ['1e1', 'x'], ['y', 'z']]);
comprobar('dos números que PHP cree iguales («10» y «1e1») son ideas distintas', count($indiceNumeros->buscarBm25(['10', '1e1'], 3)) === 2);
comprobar('ideasParaBuscar agrupa cada palabra con sus sinónimos, con los mismos términos que terminosParaBuscar',
    (static function () use ($raiz): bool {
        $c = ChatLibros\Libros\Biblioteca::conversadorDeRuta($raiz, "$raiz/datos/estaticos/ejemplos/muestra.txt");
        $ideas = $c->ideasParaBuscar('¿Qué decía el mensaje del puerto?');
        $terminos = $c->terminosParaBuscar('¿Qué decía el mensaje del puerto?');
        $juntos = array_merge(...$ideas);
        sort($juntos);
        sort($terminos);
        return $juntos === $terminos && array_filter($ideas, static fn (array $i): bool => in_array('carta', $i, true) && in_array('mensaje', $i, true)) !== [];
    })());
