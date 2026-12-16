<?php

declare(strict_types=1);

/** Citas, fuentes y registros de revisión de prueba, y los atajos para correr los validadores. */

// --- citas -------------------------------------------------------------------------------------

/** @param array<string, mixed> $cambios */
function cita(string $id, array $cambios = []): array
{
    return array_merge([
        'id' => $id, 'idioma' => 'spa', 'texto' => null, 'autor' => 'Autora de Prueba', 'fallecimiento' => 1800,
        'obra' => 'Obra de Prueba', 'ubicacion' => 'u', 'edicion' => null, 'fuentes' => [],
        'dominio_publico' => 'ok', 'tema' => ['t'], 'etiquetas' => null, 'estado' => 'sin-verificar',
        'por_comprobar' => ['x'],
    ], $cambios);
}

/** @return array<string, string|bool> */
function fuente(string $sitio): array
{
    return ['nombre' => 'S', 'url' => "https://$sitio/x", 'consultada' => '2026-10-26', 'coincide' => true];
}

const ETIQUETAS_DE_PRUEBA = [['Una', 'DET'], ['frase', 'NOUN'], ['de', 'ADP'], ['prueba', 'NOUN'], ['con', 'ADP'], ['seis', 'NUM'], ['palabras', 'NOUN']];

/** @param array<string, mixed> $cambios */
function verificada(string $id, array $cambios = []): array
{
    return cita($id, array_merge([
        'estado' => 'verificada', 'texto' => 'Una frase de prueba con seis palabras', 'edicion' => 'Ed. 1900',
        'fuentes' => [fuente('a.org'), fuente('b.org')],
    ], $cambios));
}

function palabrasDe(int $n): string
{
    return implode(' ', array_fill(0, $n, 'palabra'));
}

/** @param list<array<string, mixed>> $citas */
function correrComprobarCitas(array $citas, ?string $hoy = null): array
{
    $archivo = temporal() . '/citas.json';
    escribirJson($archivo, ['citas' => $citas]);
    return correr(RAIZ . '/bin/comprobar-citas.php', [$archivo], $hoy);
}

// --- revisiones --------------------------------------------------------------------------------

function correrComprobarRevisiones(string $filas, string $cabecera = 'idioma,alcance,elemento,veredicto,revisor,fecha,nota', ?string $hoy = null, ?string $proyecto = null): array
{
    $archivo = temporal() . '/revisiones.csv';
    file_put_contents($archivo, $cabecera . "\n" . $filas);
    return correr(($proyecto ?? RAIZ) . '/bin/comprobar-revisiones.php', [$archivo], $hoy);
}

