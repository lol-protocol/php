<?php

declare(strict_types=1);

namespace Efemerides\Pruebas;

use Efemerides\Efemerides;

/**
 * Compara los campos de dos listas asociativas: los números con decimales, con tolerancia; lo demás, exacto.
 *
 * @param array<string, mixed> $esperado
 * @param array<string, mixed> $obtenido
 */
function compararCampos(array $esperado, array $obtenido, string $donde): void
{
    Comprobador::igual(array_keys($esperado), array_keys($obtenido), "campos de $donde");
    foreach ($esperado as $campo => $valor) {
        if (is_int($valor) || is_float($valor)) {
            Comprobador::cerca((float) $valor, (float) $obtenido[$campo], 1e-6, "$campo de $donde");
        } else {
            Comprobador::igual($valor, $obtenido[$campo], "$campo de $donde");
        }
    }
}

/**
 * Movimientos, lunas, eclipses, estaciones y ángulos: lo que JS responde en `cielo` de datos/generado/vectores.json.
 *
 * @param array<string, mixed> $cielo
 */
function comprobarCielo(array $cielo): void
{
    foreach ($cielo['instantes'] as $i) {
        $jd = (float) $i['jd'];
        $movimientos = Efemerides::movimientos($jd);
        foreach ($i['movimientos'] as $cuerpo => $esperado) {
            compararCampos($esperado, $movimientos[$cuerpo], "movimiento de $cuerpo en jd $jd");
        }
        $lunas = Efemerides::lunasCercanas($jd);
        foreach ($i['lunas'] as $fase => $lados) {
            foreach ($lados as $lado => $esperada) {
                $luna = $lunas[$fase][$lado];
                Comprobador::igual($esperada === null, $luna === null, "luna $fase $lado en jd $jd: si existe");
                if ($esperada !== null && $luna !== null) {
                    compararCampos($esperada, $luna, "luna $fase $lado en jd $jd");
                }
            }
        }
        $eclipses = Efemerides::eclipsesCercanos($jd);
        foreach ($i['eclipses'] as $astro => $lados) {
            foreach ($lados as $lado => $esperado) {
                $eclipse = $eclipses[$astro][$lado];
                Comprobador::igual($esperado === null, $eclipse === null, "eclipse de $astro $lado en jd $jd: si existe");
                if ($esperado !== null && $eclipse !== null) {
                    compararCampos($esperado, $eclipse, "eclipse de $astro $lado en jd $jd");
                }
            }
        }
        $angulos = Efemerides::angulosEntreAstros(Efemerides::longitudes($jd));
        Comprobador::igual(count($i['angulos']), count($angulos), "cuántos ángulos en jd $jd");
        foreach ($angulos as $n => $angulo) {
            compararCampos($i['angulos'][$n], $angulo, "ángulo $n en jd $jd");
        }
    }

    foreach ($cielo['estaciones'] as $a) {
        $donde = "{$a['calendario']} {$a['anio']}";
        $estaciones = Efemerides::estacionesDelAnio($a['anio'], $a['calendario'], (float) $a['zona']);
        Comprobador::igual(count($a['estaciones']), count($estaciones), "cuántas estaciones en $donde");
        foreach ($estaciones as $n => $estacion) {
            compararCampos($a['estaciones'][$n], $estacion, "estación $n en $donde");
        }
    }

    $longitudes = Efemerides::longitudes(2451545.0);
    Comprobador::lanza(fn () => Efemerides::movimientos(NAN), 'movimientos con jd NaN');
    Comprobador::lanza(fn () => Efemerides::lunasCercanas(0.0), 'lunas fuera del rango');
    Comprobador::lanza(fn () => Efemerides::eclipsesCercanos(0.0), 'eclipses fuera del rango');
    Comprobador::lanza(fn () => Efemerides::estacionesDelAnio(3001, 'gregoriano'), 'estaciones de 3001');
    Comprobador::lanza(fn () => Efemerides::estacionesDelAnio(2024, 'gregoriano', 15), 'estaciones con zona 15');
    Comprobador::lanza(fn () => Efemerides::angulosEntreAstros($longitudes, 15), 'ángulos con tolerancia 15');
    Comprobador::lanza(fn () => Efemerides::angulosEntreAstros(['sol' => 1.0]), 'ángulos sin todas las longitudes');
}
