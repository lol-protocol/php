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
