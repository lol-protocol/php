<?php

declare(strict_types=1);

/** Los ejemplos del README, a mano. Lo carga ejecutar.php. */

use SignosZodiacales\Zodiaco;

// Ejemplos del README, a mano y en el orden en que se leen.
igual('aries', Zodiaco::signoOccidental(utc('1990-04-03'))['id'], 'ejemplo: Aries');
igual('piscis', Zodiaco::signoOccidental(utc('1990-04-03'), 'sideral')['id'], 'ejemplo: Piscis sideral');
$caballo = Zodiaco::animalChino(2026);
igual('caballo', $caballo['signo']['id'], 'ejemplo: 2026 es Caballo');
igual('fuego', $caballo['elemento_del_anio'], 'ejemplo: 2026 es de Fuego');
igual('丙午', $caballo['tronco']['hanzi'] . $caballo['signo']['rama']['hanzi'], 'ejemplo: 2026 es 丙午');
igual('serpiente', Zodiaco::animalChinoDeFecha(utc('2026-02-16'))['signo']['id'], 'ejemplo: 16/02/2026 aún es Serpiente');
igual('Caballo de Fuego', Zodiaco::nombreDelAnio(2026, 'es'), 'ejemplo: nombre en español');
igual('火马', Zodiaco::nombreDelAnio(2026, 'zh'), 'ejemplo: nombre en chino');
igual('alta', Zodiaco::compatibilidad('rata', 'dragon')['afinidad'], 'ejemplo: rata y dragón');
igual('baja', Zodiaco::compatibilidad('rata', 'caballo')['afinidad'], 'ejemplo: rata y caballo');
// Ejemplos de los ángeles y demonios, como los del README.
$tres = utc('1990-04-03');
igual(['Sitael', 'serafines', [[3, 31], [4, 4]]], [Zodiaco::angelDeFecha($tres)['angel']['nombre'], Zodiaco::angelDeFecha($tres)['coro'], Zodiaco::angelDeFecha($tres)['tramo']], 'ejemplo: ángel del 3 de abril');
igual('Vassago', Zodiaco::demonioDeFecha($tres)['demonio']['nombre'], 'ejemplo: demonio del 3 de abril');
igual('Construcción, protección, nobleza', Zodiaco::cualidadesDe('angel', 3, 'es'), 'ejemplo: cualidades de Sitael');
igual('İrade, başlangıçlar, enerji', Zodiaco::cualidadesDe('angel', 1, 'tr'), 'ejemplo: la i con punto en turco');
// Ejemplos de los árboles y la Luna, como los del README.
igual(['Fearn', 'aliso'], [Zodiaco::arbolCelta($tres)['mes']['ogham'], Zodiaco::arbolCelta($tres)['arbol']['nombres']['es']], 'ejemplo: mes celta del 3 de abril');
igual(null, Zodiaco::arbolCelta(utc('2025-12-23')), 'ejemplo: el 23 de diciembre no tiene árbol');
igual('serbal', Zodiaco::arbolDeFecha($tres)['arbol']['nombres']['es'], 'ejemplo: árbol del horóscopo del 3 de abril');
$luna = Zodiaco::nakshatraDeInstante(new DateTimeImmutable('1992-04-12T00:00:00+00:00'));
igual(['Ashlesha', 'Nagkesar'], [$luna['nakshatra']['nombre'], $luna['nakshatra']['arbol']], 'ejemplo: nakshatra del 12/04/1992');
igual('Equilibrio, sabiduría, paz', Zodiaco::rasgosDe('horoscopo', 'olivo', 'es'), 'ejemplo: rasgos del olivo');
// Ejemplos de la numerología, como los del README.
igual([8, 11, 22, 33], array_map(fn (string $f): int => Zodiaco::caminoDeVida(utc($f)), ['1990-04-03', '1980-01-19', '1980-01-03', '1980-04-29']), 'ejemplo: caminos de vida');
igual(8, Zodiaco::anioPersonal($tres, 2026), 'ejemplo: año personal');
igual('Intuición, inspiración, idealismo', Zodiaco::rasgosDeNumero(11, 'es'), 'ejemplo: rasgos del 11');
// Un datetime con huso en animalChinoDeFecha cuenta por su día local, no por el de China.
igual('serpiente', Zodiaco::animalChinoDeFecha(new DateTimeImmutable('2026-02-16T20:00:00+00:00'))['signo']['id'], 'ejemplo: el día local manda en animalChinoDeFecha');
igual('caballo', Zodiaco::animalChinoDeInstante(new DateTimeImmutable('2026-02-16T20:00:00+00:00'))['signo']['id'], 'ejemplo: el instante pasa a la hora de China');
// El mismo instante da lo mismo en cualquier huso.
igual(
    Zodiaco::animalChinoDeInstante(new DateTimeImmutable('2026-02-17T07:00:00-08:00'))['anio_lunar'],
    Zodiaco::animalChinoDeInstante(new DateTimeImmutable('2026-02-17T15:00:00+00:00', new DateTimeZone('Asia/Tokyo')))['anio_lunar'],
    'ejemplo: el mismo instante en dos husos',
);
