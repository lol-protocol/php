<?php

declare(strict_types=1);

/**
 * Pruebas del port a PHP, sin dependencias. Uso, desde la carpeta php/: php pruebas/ejecutar.php
 *
 *   casos/vectores-de-js.php   lo que JS responde (datos/generado/vectores.json): fechas, posiciones, días, estilo antiguo
 *   casos/cielo.php            también de los vectores: movimientos, lunas, eclipses, estaciones y ángulos
 *   casos/horizons.php         contra JPL Horizons (datos/estatico/referencia-horizons.json), sin pasar por JS
 *   casos/ejemplos.php         los ejemplos del README
 *   casos/errores.php          lo que tiene que lanzar
 */

require __DIR__ . '/../src/Efemerides.php';
require __DIR__ . '/ayudas.php';
require __DIR__ . '/casos/vectores-de-js.php';
require __DIR__ . '/casos/cielo.php';
require __DIR__ . '/casos/horizons.php';
require __DIR__ . '/casos/ejemplos.php';
require __DIR__ . '/casos/errores.php';

use Efemerides\Pruebas\Comprobador;

use function Efemerides\Pruebas\comprobarCasosDeError;
use function Efemerides\Pruebas\comprobarCielo;
use function Efemerides\Pruebas\comprobarContraHorizons;
use function Efemerides\Pruebas\comprobarEjemplosDelReadme;
use function Efemerides\Pruebas\comprobarVectoresDeJs;
use function Efemerides\Pruebas\leerJson;

$vectores = leerJson(__DIR__ . '/../../datos/generado/vectores.json');
comprobarVectoresDeJs($vectores);
comprobarCielo($vectores['cielo']);
$peor = comprobarContraHorizons(leerJson(__DIR__ . '/../../datos/estatico/referencia-horizons.json'));
comprobarEjemplosDelReadme();
comprobarCasosDeError();

$fallos = Comprobador::fallos();
if ($fallos) {
    fwrite(STDERR, count($fallos) . ' de ' . Comprobador::comprobaciones() . " comprobaciones fallaron:\n  " . implode("\n  ", array_slice($fallos, 0, 40)) . "\n");
    exit(1);
}
echo 'OK: ' . Comprobador::comprobaciones() . ' comprobaciones (peor error contra Horizons: ' . round($peor['modelo'], 3) . '° del modelo, ' . round($peor['puntaAPunta'], 3) . "° de punta a punta).\n";
