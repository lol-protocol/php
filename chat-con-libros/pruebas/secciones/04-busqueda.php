<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: los vectores y la evaluación de la búsqueda.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes (comprobar, carpeta_temporal, crear_arbol).
 */

use ChatLibros\Busqueda\Indice;
use ChatLibros\Chat\Conversador;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Normalizador;
use ChatLibros\Texto\Sinonimos;

echo "Vectores (pruebas/datos/vectores.tsv)\n";
$indiceLibro = new Indice(array_map(static fn (array $p): array => Normalizador::terminos($p['texto']), $libro->pasajes));
$filas = 0;
foreach (Lineas::filasDelArchivo("$raiz/pruebas/datos/vectores.tsv") as [$consulta, $pasaje, $puntaje]) {
    $mejor = $indiceLibro->buscar($sinonimos->expandir(Normalizador::terminos($consulta)), 1)[0];
    $filas++;
    comprobar(
        "«{$consulta}» → pasaje {$pasaje}, puntaje {$puntaje}",
        (int) $pasaje === $mejor['pasaje'] && sprintf('%.6f', $mejor['puntaje']) === $puntaje,
        sprintf('obtuve pasaje %d, puntaje %.6f', $mejor['pasaje'], $mejor['puntaje']),
    );
}
comprobar('el archivo tiene consultas', $filas > 0);

echo "Evaluación de la búsqueda (pruebas/datos/evaluacion.tsv)\n";
$acierta = static function (?Sinonimos $sinonimos) use ($indiceLibro): array {
    $aciertos = 0;
    $filas = 0;
    foreach (Lineas::filasDelArchivo(dirname(__DIR__, 2) . '/pruebas/datos/evaluacion.tsv') as [$pregunta, $aceptables]) {
        $terminos = Normalizador::terminos($pregunta);
        if ($sinonimos !== null) {
            $terminos = $sinonimos->expandir($terminos);
        }
        $filas++;
        foreach ($indiceLibro->buscar($terminos, Conversador::MAX_CITAS) as $r) {
            if ($r['puntaje'] >= Conversador::UMBRAL && in_array((string) $r['pasaje'], explode(',', $aceptables), true)) {
                $aciertos++;
                break;
            }
        }
    }
    return [$aciertos, $filas];
};
[$conSin, $n] = $acierta($sinonimos);
[$sinSin] = $acierta(null);
echo "  con sinónimos: $conSin de $n; sin sinónimos: $sinSin de $n\n";
comprobar('con sinónimos acierta todas las preguntas de la evaluación', $n > 0 && $conSin === $n, "$conSin de $n");
comprobar('los sinónimos mejoran la búsqueda', $conSin > $sinSin, "con $conSin, sin $sinSin");

echo "Indice::buscar con más resultados pedidos que pasajes que comparten palabras\n";
$indiceCeros = new Indice([['luna', 'mar'], ['sol'], ['luna'], ['rio'], ['luna', 'sol']]);
$todos = $indiceCeros->buscar(['luna'], 10);
comprobar('buscar da primero los pasajes con la palabra (por puntaje: el que solo la tiene, el que la comparte con una rara, y así) y después los demás, por orden, con puntaje 0',
    array_column($todos, 'pasaje') === [2, 4, 0, 1, 3] && $todos[3]['puntaje'] === 0.0 && $todos[4]['puntaje'] === 0.0 && $todos[0]['puntaje'] > $todos[1]['puntaje'], json_encode($todos) ?: '');
comprobar('buscar con k justo en el límite de los que tienen la palabra no agrega ceros, y con k = 0 no da nada',
    array_column($indiceCeros->buscar(['luna'], 3), 'pasaje') === [2, 4, 0] && $indiceCeros->buscar(['luna'], 0) === []);
comprobar('buscar con una palabra que ningún pasaje tiene da los primeros por orden, con puntaje 0',
    array_column($indiceCeros->buscar(['zzz'], 2), 'pasaje') === [0, 1] && $indiceCeros->buscar(['zzz'], 2)[0]['puntaje'] === 0.0);

echo "Indice::buscar con pocos resultados pedidos da lo mismo que ordenar todo y cortar\n";
// Muchos pasajes con la palabra y con puntajes repetidos (los empates en el corte tienen que quedar ordenados por pasaje).
$pasajesVarios = [];
for ($i = 0; $i < 60; $i++) {
    $pasajesVarios[] = array_merge(['luna'], $i % 3 === 0 ? ['mar'] : [], $i % 5 === 0 ? ['sol', 'sol'] : [], $i % 7 === 0 ? ['rio'] : [], ['relleno' . ($i % 4)]);
}
$indiceVarios = new Indice($pasajesVarios);
$igual = true;
foreach ([['luna'], ['luna', 'mar'], ['sol', 'rio', 'luna'], ['relleno1', 'mar'], ['zzz']] as $consultaVarios) {
    $completo = $indiceVarios->buscar($consultaVarios, 60);
    foreach ([1, 2, 3, 5, 10, 14, 15, 16, 30, 59, 60, 100] as $kVarios) {
        $igual = $igual && $indiceVarios->buscar($consultaVarios, $kVarios) === array_slice($completo, 0, $kVarios);
    }
}
comprobar('buscar(k) es siempre el comienzo de buscar(todos), con empates en el corte y con k de 1 a más que los pasajes', $igual);
