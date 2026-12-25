<?php

declare(strict_types=1);

/** Validar la lista entera de datos/dinamicos/citas.json: los campos, el idioma, el id y el estado de cada una. */

/**
 * Los errores de una cita en la lista (o ninguno), sin repetir ids ni contar su estado dos veces.
 *
 * @param array<string, array<string, mixed>> $idiomas por código
 * @param array<string, true> $idsVistos se completa con el id de esta cita
 * @param array<string, int> $porEstado se suma 1 al estado de esta cita si es válido
 * @return list<string>
 */
function erroresDeCitaEnLista(mixed $cita, int $indice, array $idiomas, array &$idsVistos, array &$porEstado): array
{
    $donde = 'cita ' . ($indice + 1) . (is_array($cita) && isset($cita['id']) && is_string($cita['id']) ? " ({$cita['id']})" : '');
    if (!is_array($cita)) {
        return ["$donde: no es un objeto."];
    }
    $faltan = array_diff(CAMPOS_DE_CITA, array_keys($cita));
    if ($faltan !== []) {
        return ["$donde: faltan campos: " . implode(', ', $faltan) . '.'];
    }
    if (!is_string($cita['idioma']) || !isset($idiomas[$cita['idioma']])) {
        return ["$donde: idioma desconocido «" . valorEnMensaje($cita['idioma']) . "» (código de 3 letras, ver datos/estaticos/idiomas.json)."];
    }
    $errores = [];
    if (!is_string($cita['id']) || !preg_match('/^[a-z]{3}-[a-z0-9]+\z/', $cita['id']) || !str_starts_with($cita['id'], $cita['idioma'] . '-')) {
        $errores[] = "$donde: el id debe ser «" . valorEnMensaje($cita['idioma']) . "-» seguido de letras o números.";
    } elseif (isset($idsVistos[$cita['id']])) {
        $errores[] = "$donde: el id " . valorEnMensaje($cita['id']) . " está repetido.";
    }
    if (is_string($cita['id'])) {
        $idsVistos[$cita['id']] = true;
    }
    if (!in_array($cita['estado'], ESTADOS_DE_CITA, true)) {
        return [...$errores, "$donde: estado desconocido «" . valorEnMensaje($cita['estado']) . "» (debe ser " . implode(', ', ESTADOS_DE_CITA) . ').'];
    }
    $porEstado[$cita['estado']]++;
    return [...$errores, ...erroresDeCita($cita, $donde, $idiomas[$cita['idioma']])];
}

/**
 * Las citas de datos/dinamicos/citas.json, para quien las lee sin validarlas (el generador, el revisor, el segundo
 * etiquetador): solo asegura que sean una lista de objetos con id, idioma y estado de texto, que es lo que esos
 * scripts dan por hecho. Lo demás de cada ficha lo juzga bin/comprobar-citas.php.
 *
 * @return list<array<string, mixed>>
 * @throws RuntimeException|JsonException si el archivo no se puede leer o no tiene esa forma
 */
function leerCitas(): array
{
    $citas = leerJson(DATOS_DINAMICOS . '/citas.json')['citas'] ?? null;
    if (!is_array($citas) || !array_is_list($citas)) {
        throw new RuntimeException('datos/dinamicos/citas.json: «citas» debe ser una lista de fichas.');
    }
    foreach ($citas as $indice => $cita) {
        if (!is_array($cita) || !is_string($cita['id'] ?? null) || !is_string($cita['idioma'] ?? null) || !is_string($cita['estado'] ?? null)) {
            throw new RuntimeException('datos/dinamicos/citas.json: la cita ' . ($indice + 1) . ' no es un objeto con id, idioma y estado de texto (bin/comprobar-citas.php dice qué falta).');
        }
    }
    return $citas;
}

/**
 * @param array<string, mixed> $datos el contenido de citas.json
 * @param array<string, array<string, mixed>> $idiomas por código
 * @return array{list<string>, array<string, int>} los errores y cuántas citas hay por estado
 */
function validarCitas(array $datos, array $idiomas): array
{
    $errores = [];
    $idsVistos = [];
    $porEstado = array_fill_keys(ESTADOS_DE_CITA, 0);
    $lista = $datos['citas'] ?? null;
    if (!is_array($lista) || !array_is_list($lista)) {
        return [['«citas» debe ser una lista de fichas.'], $porEstado];
    }
    foreach ($lista as $indice => $cita) {
        array_push($errores, ...erroresDeCitaEnLista($cita, $indice, $idiomas, $idsVistos, $porEstado));
    }
    return [$errores, $porEstado];
}
