<?php

declare(strict_types=1);

/** Lo que no está en los vectores: años bisiestos, piezas internas y robustez. Lo carga ejecutar.php. */

use SignosZodiacales\Nucleo\{Calendario, Frases, Luna, Signos};
use SignosZodiacales\Zodiaco;

// Los tramos no dependen del año: el decanato y los 72 son los mismos en un bisiesto (2024) y en un año normal (2025),
// y el 29/02 cuenta con el 28/02. Antes el 10/03/2024 daba el decanato 3 y el 10/03/2025, el 2.
for ($n = 0; $n < 365; $n++) {
    $d25 = utc('2025-01-01')->modify("+$n days");
    $d24 = dia($d25->format('m-d'));
    foreach (Zodiaco::SISTEMAS as $sistema) {
        igual(Zodiaco::decanato($d25, $sistema)['numero'], Zodiaco::decanato($d24, $sistema)['numero'], "decanato igual en bisiesto $sistema " . $d25->format('m-d'));
    }
    igual(Zodiaco::angelDeFecha($d25)['tramo'], Zodiaco::angelDeFecha($d24)['tramo'], 'ángel igual en bisiesto ' . $d25->format('m-d'));
}
igual(
    Zodiaco::angelDeFecha(utc('2025-02-28'))['angel']['numero'],
    Zodiaco::angelDeFecha(utc('2024-02-29'))['angel']['numero'],
    'el 29/02 cuenta con el 28/02',
);
igual(2, Zodiaco::decanato(utc('2024-03-10'))['numero'], 'el 10/03/2024 ya no cambia de decanato');
$piscis = array_values(array_filter(Zodiaco::cargarDatos()['signos'], fn (array $x): bool => $x['id'] === 'piscis'))[0];
igual(Zodiaco::tramosDeDecanatos($piscis), Zodiaco::tramosDeDecanatos($piscis, 'tropical', 2024), 'tramosDeDecanatos ignora el año obsoleto');
igual(Zodiaco::tramosDeEspiritus('piscis'), Zodiaco::tramosDeEspiritus('piscis', 2024), 'tramosDeEspiritus ignora el año obsoleto');
igual([[[2, 19], [2, 28]], [[3, 1], [3, 10]], [[3, 11], [3, 20]]], Zodiaco::tramosDeDecanatos($piscis), 'tramos de Piscis');

// Las piezas que comparten los módulos del núcleo.
igual([2, 29], Calendario::mesDia(utc('2024-02-29')), 'Calendario::mesDia da [mes, día] sin ceros');
igual([0, 11, null], [Signos::posicion('occidental', 'aries'), Signos::posicion('occidental', 'piscis'), Signos::posicion('occidental', 'rata')], 'Signos::posicion busca solo entre los de su tipo');
igual(0, Signos::posicion('chino', 'rata'), 'Signos::posicion: la rata abre el zodiaco chino');
lanza(fn () => Zodiaco::aniosDelAnimal('aries', 2000, 2030), 'aniosDelAnimal con un signo que no es un animal');
lanza(fn () => Zodiaco::regentesDeDecanatos('rata'), 'regentesDeDecanatos con un signo que no es occidental');

// Una clave que no está en ningún glosario lanza una excepción clara (antes se descartaba en silencio).
$frase = new ReflectionMethod(Frases::class, 'frase');
lanza(fn () => $frase->invoke(null, ['inventada'], 'es', [[]], ['es' => ', ']), 'frase con una clave sin glosario');
igual('Uno, dos', $frase->invoke(null, ['x', 'y'], 'es', [['x' => ['es' => 'uno']], ['y' => ['es' => 'dos']]], ['es' => ', ']), 'frase busca en varios glosarios');

// Los arrays de PHP se copian al pasarlos: modificar lo que devuelve una consulta no toca las siguientes.
$a = Zodiaco::arbolCelta(utc('2025-06-10'));
$a['mes']['rasgos'][] = 'X';
$a['arbol']['nombres'] = [];
$b = Zodiaco::arbolCelta(utc('2025-06-11'));
igual(false, in_array('X', $b['mes']['rasgos'], true), 'modificar el resultado no corrompe los datos');
igual(true, count($b['arbol']['nombres']) === 30, 'los nombres siguen en los 30 idiomas');

// Los textos salen igual aunque la aplicación haya cambiado la codificación interna de mbstring (y vacío sigue vacío).
$codificacion = mb_internal_encoding();
mb_internal_encoding('ISO-8859-1');
igual('Любовь', Zodiaco::mayusculaInicial('любовь', 'ru'), 'mayusculaInicial con otra codificación interna');
mb_internal_encoding($codificacion);
igual('', Zodiaco::mayusculaInicial('', 'es'), 'mayusculaInicial de un texto vacío');
lanza(fn () => Zodiaco::tramosDeDecanatos($piscis, 'marciano'), 'tramosDeDecanatos con un sistema desconocido');
try {
    Zodiaco::tramosDeDecanatos(['id' => 'rata']);
    igual('una excepción', 'nada', 'tramosDeDecanatos con un animal chino');
} catch (InvalidArgumentException $e) {
    igual("solo los signos occidentales tienen decanatos, no 'rata'", $e->getMessage(), 'tramosDeDecanatos con un animal chino');
}
igual(false, str_contains((string) (new ReflectionMethod(Zodiaco::class, 'tramosDeEspiritus'))->getDocComment(), '@deprecated'), 'tramosDeEspiritus no está obsoleto, solo su $anio');

// -1e-17 llevado a [0, 360) daba 360.0 justo, y de ahí salía el nakshatra 27, que no existe (van de 0 a 26).
igual([0.0, 0.0, 0.0, 270.0, 5.0], array_map(Luna::modulo360(...), [-1e-17, 0.0, 360.0, -90.0, 725.0]), 'modulo360 nunca llega a 360');
// Una longitud justo en el límite (40°, 80°…) es del nakshatra que empieza, y la última antes de 360 es del 27.
igual([0, 3, 6, 9, 12, 15, 18, 21, 24, 26], array_map(Luna::posicionDelNakshatra(...), [0.0, 40.0, 80.0, 120.0, 160.0, 200.0, 240.0, 280.0, 320.0, 359.99999999999994]), 'posicionDelNakshatra en los límites');

igual(Zodiaco::COROS, Zodiaco::CHOROS, 'CHOROS, el nombre viejo mal escrito, sigue valiendo');
