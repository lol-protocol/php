<?php

declare(strict_types=1);

/** Las fechas y el año de corte de los derechos salen de «hoy», que se fija para que las pruebas no dependan del reloj. */

$pruebas['comprobar-citas: el último año de fallecimiento avanza con el año (vida+100: el de hoy menos 101)'] = function (): void {
    $de = static fn (int $anio): array => [cita('spa-a1', ['fallecimiento' => $anio])];
    pasa(correrComprobarCitas($de(1925), '2026-11-06'), 'Citas correctas');
    rechaza(correrComprobarCitas($de(1926), '2026-11-06'), 'solo entran fallecidos hasta 1925');
    rechaza(correrComprobarCitas($de(1926), '2026-12-31'), 'solo entran fallecidos hasta 1925');
    pasa(correrComprobarCitas($de(1926), '2027-01-01'), 'Citas correctas');
    rechaza(correrComprobarCitas($de(1927), '2027-01-01'), 'solo entran fallecidos hasta 1926');
};
$pruebas['ultimoAnioDeFallecimiento() sale del año de hoy'] = function (): void {
    foreach (['2026-11-06' => 1925, '2026-12-31' => 1925, '2027-01-01' => 1926, '2030-06-15' => 1929] as $hoy => $esperado) {
        putenv('CITAS_POS_HOY=' . $hoy);
        $obtenido = ultimoAnioDeFallecimiento();
        putenv('CITAS_POS_HOY=' . HOY_EN_PRUEBAS);
        igual($esperado, $obtenido);
    }
};
$pruebas['comprobar-citas: una fuente consultada después de hoy se rechaza, y la de hoy se acepta'] = function (): void {
    $con = static fn (string $fecha): array => [verificada('spa-f1', ['fuentes' => [array_merge(fuente('a.org'), ['consultada' => $fecha]), fuente('b.org')]])];
    pasa(correrComprobarCitas($con('2026-11-06')), 'Citas correctas');
    rechaza(correrComprobarCitas($con('2026-11-07')), 'la fuente 1 necesita');
    rechaza(correrComprobarCitas($con('2099-01-01')), 'no posterior a hoy');
};
$pruebas['comprobar-revisiones: una revisión fechada después de hoy se rechaza, y la de hoy se acepta'] = function (): void {
    pasa(correrComprobarRevisiones("spa,etiquetas,spa-1,correcto,Ana,2026-11-06,\n"), '1 fila(s)');
    rechaza(correrComprobarRevisiones("spa,etiquetas,spa-1,correcto,Ana,2026-11-07,\n"), 'es posterior a hoy');
    rechaza(correrComprobarRevisiones("spa,etiquetas,spa-1,correcto,Ana,2099-01-01,\n"), 'es posterior a hoy');
};
$pruebas['una CITAS_POS_HOY que no es una fecha la avisan los dos validadores'] = function (): void {
    rechaza(correr(RAIZ . '/bin/comprobar-citas.php', [], 'ayer'), 'CITAS_POS_HOY');
    rechaza(correr(RAIZ . '/bin/comprobar-revisiones.php', [], 'ayer'), 'CITAS_POS_HOY');
};
