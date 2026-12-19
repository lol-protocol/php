<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: el reordenamiento por cobertura de la búsqueda de libro largo (Indice::reordenarPorCobertura).
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes.
 */

use ChatLibros\Busqueda\Indice;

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
