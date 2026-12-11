<?php

declare(strict_types=1);

/**
 * Las reglas de datos/dinamicos/revisiones.csv: columnas, alcances, veredictos y que cada fila nombre algo que existe y se pueda
 * revisar. El registro es el mismo formato que el de Listado-colores/, con las citas en lugar de los colores.
 */

const COLUMNAS_DE_REVISION = ['idioma', 'alcance', 'elemento', 'veredicto', 'revisor', 'fecha', 'nota'];
const ALCANCES_DE_REVISION = ['cita', 'traduccion', 'etiquetas'];
const VEREDICTOS_DE_REVISION = ['correcto', 'corregir', 'corregido', 'dudoso'];

/**
 * Los elementos que se pueden revisar con cada alcance: los que existen y ya tienen lo que ese alcance revisa.
 * «cita» y «traduccion» piden que la cita tenga texto; «etiquetas», que tenga etiquetas (las frases de prueba de
 * datos/estaticos/ejemplos.json también se pueden revisar, solo en este alcance).
 *
 * @return array{existen: array<string, array<string, true>>, revisables: array<string, array<string, true>>}
 */
function elementosRevisables(): array
{
    $archivoDeCitas = DATOS_DINAMICOS . '/citas.json';
    $citas = is_file($archivoDeCitas) ? (leerJson($archivoDeCitas)['citas'] ?? []) : [];
    $existenCitas = $conTexto = $conEtiquetas = [];
    foreach ($citas as $cita) {
        $id = (string) $cita['id'];
        $existenCitas[$id] = true;
        if (esTextoNoVacio($cita['texto'] ?? null)) {
            $conTexto[$id] = true;
        }
        if (is_array($cita['etiquetas'] ?? null)) {
            $conEtiquetas[$id] = true;
        }
    }
    $frasesDePrueba = [];
    foreach (leerJson(DATOS_ESTATICOS . '/ejemplos.json')['ejemplos'] as $ejemplo) {
        foreach ($ejemplo['frases'] as $frase) {
            $frasesDePrueba[(string) $frase['id']] = true;
        }
    }
    return [
        'existen' => ['cita' => $existenCitas, 'traduccion' => $existenCitas, 'etiquetas' => $existenCitas + $frasesDePrueba],
        'revisables' => ['cita' => $conTexto, 'traduccion' => $conTexto, 'etiquetas' => $conEtiquetas + $frasesDePrueba],
    ];
}

/**
 * Los errores de una fila (sin contar que repita a otra).
 *
 * @param list<string|null> $fila
 * @param list<string> $codigosDeIdioma
 * @param array{existen: array<string, array<string, true>>, revisables: array<string, array<string, true>>} $elementos
 * @return list<string>
 */
function erroresDeFilaDeRevision(int $numero, array $fila, array $codigosDeIdioma, array $elementos): array
{
    $errores = [];
    [$idioma, $alcance, $elemento, $veredicto, $revisor, $fecha, $nota] = $fila;
    if (!in_array($idioma, $codigosDeIdioma, true)) {
        $errores[] = "fila $numero: idioma desconocido «{$idioma}» (código de 3 letras, ver datos/estaticos/idiomas.json).";
    }
    if (!in_array($alcance, ALCANCES_DE_REVISION, true)) {
        $errores[] = "fila $numero: alcance desconocido «{$alcance}» (debe ser " . implode(', ', ALCANCES_DE_REVISION) . ').';
    } elseif (!isset($elementos['existen'][$alcance][$elemento])) {
        $errores[] = "fila $numero: el elemento «{$elemento}» no existe para el alcance $alcance.";
    } elseif (!isset($elementos['revisables'][$alcance][$elemento])) {
        $errores[] = "fila $numero: el elemento «{$elemento}» aún no tiene " . ($alcance === 'etiquetas' ? 'etiquetas' : 'texto') . " que revisar con el alcance $alcance.";
    } elseif (!str_starts_with($elemento, $idioma . '-')) {
        $errores[] = "fila $numero: el elemento «{$elemento}» no es del idioma $idioma (los ids empiezan por el código del idioma).";
    }
    if (!in_array($veredicto, VEREDICTOS_DE_REVISION, true)) {
        $errores[] = "fila $numero: veredicto desconocido «{$veredicto}» (debe ser " . implode(', ', VEREDICTOS_DE_REVISION) . ').';
    }
    if (trim($revisor) === '') {
        $errores[] = "fila $numero: falta el revisor.";
    }
    if (!esFechaValida($fecha)) {
        $errores[] = "fila $numero: la fecha «{$fecha}» no es AAAA-MM-DD.";
    } elseif (!esFechaNoFutura($fecha)) {
        $errores[] = "fila $numero: la fecha «{$fecha}» es posterior a hoy.";
    }
    if (in_array($veredicto, VEREDICTOS_QUE_BLOQUEAN, true) && trim($nota) === '') {
        $errores[] = "fila $numero: con «{$veredicto}» la nota es obligatoria.";
    }
    return $errores;
}

/**
 * Los errores de todo el registro: los de cada fila y las filas repetidas (una por revisor, idioma, alcance y elemento).
 *
 * @param array{cabecera: list<string|null>, filas: list<array{int, list<string|null>}>} $registro
 * @param list<string> $codigosDeIdioma
 * @param array{existen: array<string, array<string, true>>, revisables: array<string, array<string, true>>} $elementos
 * @return list<string>
 */
function erroresDeRevisiones(array $registro, array $codigosDeIdioma, array $elementos): array
{
    $errores = [];
    $vistas = [];
    foreach ($registro['filas'] as [$numero, $fila]) {
        if (count($fila) !== count(COLUMNAS_DE_REVISION)) {
            $errores[] = "fila $numero: tiene " . count($fila) . ' columnas, deben ser ' . count(COLUMNAS_DE_REVISION) . '.';
            continue;
        }
        array_push($errores, ...erroresDeFilaDeRevision($numero, $fila, $codigosDeIdioma, $elementos));
        [$idioma, $alcance, $elemento, , $revisor] = $fila;
        $clave = implode('|', [$idioma, $alcance, $elemento, $revisor]);
        if (isset($vistas[$clave])) {
            $errores[] = "fila $numero: ya hay una fila de $revisor para $idioma/$alcance/$elemento (fila {$vistas[$clave]}); edita esa en lugar de repetirla.";
        }
        $vistas[$clave] = $numero;
    }
    return $errores;
}
