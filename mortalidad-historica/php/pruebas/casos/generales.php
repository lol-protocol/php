<?php

declare(strict_types=1);

// Los ejemplos del README, la normalización y los casos de error. Lo incluye ejecutar.php: comparte con él $m, $vectores y las funciones de apoyo.php.

use MortalidadHistorica\Mortalidad;

// Los ejemplos del README.
casiIgual(36.2, $m->esperanzaRestante('SE', 1805), 'README: esperanza al nacer, Suecia 1800-1809');
casiIgual(47.3, $m->esperanzaRestante('SE', 1805, 5), 'README: esperanza a los 5');
casiIgual(0.687, $m->supervivencia('SE', 1805), 'README: supervivencia a los 5');
igual(['totales' => 97306, 'viruela' => 655], $m->muertesLondres(1665), 'README: Londres 1665');
igual('ictus', $m->causaModerna('Apoplejía', 'spa')[0]['causa_id'], 'README: apoplejía');
igual('peste_negra', $m->epidemiasEn(1348, null, 'IT')[0]['id'], 'README: la peste negra alcanza a Italia');
igual([], $m->epidemiasEn(1348, null, 'CL'), 'README: y no a Chile');

// Normalización: la misma que comun.normalizar.
igual('schlagfluss', Mortalidad::normalizar('  Schlagfluß '), 'normalizar ß');
igual('colera morbo', Mortalidad::normalizar('CÓLERA   morbo'), 'normalizar tildes y espacios');
igual(Mortalidad::normalizar('السل'), Mortalidad::normalizar('اَلسُّلّ'), 'normalizar vocales árabes');

// Errores.
lanza(fn () => $m->causaModerna('tisis', 'es'), 'idioma de dos letras');
lanza(fn () => $m->epidemiasEn(1900, 'Atlantida'), 'región inexistente');
lanza(fn () => $m->epidemiasEn(1900, null, 'ZZ'), 'país inexistente');
lanza(fn () => $m->esperanzaRestante('CL', 1900, 0, 'X'), 'sexo inválido');
lanza(fn () => $m->supervivencia('CL', 1900, 5, 'x'), 'sexo inválido (minúscula)');
igual(null, $m->esperanzaRestante('XX', 1900), 'país sin serie: null, no una excepción');
igual(null, $m->esperanzaRestante('CL', 1900, 20), 'edad que no está: null');
igual(null, $m->bandaEsperanza('XX', 1900), 'banda de un país sin serie: null');
igual(true, $m->bandaEsperanza('SE', 1805, 15) !== null, 'banda a los 15: hay');
casiIgual(36.4, $m->esperanzaRestante('GB', 1545), 'README: Reino Unido antes de 1800');
igual(true, $m->esperanzaRestante('CL', 1900, 15) !== null, 'edad 15: hay dato (modelado)');

// Las listas que el port repite a mano son las de Python (vectores.json las trae de comun.py).
igual($vectores['constantes']['idiomas'], Mortalidad::IDIOMAS, 'constantes: idiomas');
igual($vectores['constantes']['regiones'], Mortalidad::REGIONES, 'constantes: regiones');
igual($vectores['constantes']['sexos'], Mortalidad::SEXOS, 'constantes: sexos');
igual($vectores['constantes']['edades_del_modelo'], MortalidadHistorica\Modelo::EDADES, 'constantes: grupos de edad del modelo');
igual($vectores['constantes']['edad_maxima'], MortalidadHistorica\Lectura::EDAD_MAXIMA, 'constantes: edad máxima');
$ordenDeConfianza = (new ReflectionClassConstant(MortalidadHistorica\Causas::class, 'ORDEN_CONFIANZA'))->getValue();
igual($vectores['constantes']['confianzas'], array_keys($ordenDeConfianza), 'constantes: confianzas, de la más segura a la menos');
