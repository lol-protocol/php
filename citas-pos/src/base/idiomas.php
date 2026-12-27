<?php

declare(strict_types=1);

/**
 * Un valor para lang=: el idioma de dos o tres letras y, si hace falta, la escritura (es, zh-Hans). Se ancla con \z y
 * no con $, que en PHP también casa antes de un salto de línea final.
 */
function esLangValido(string $lang): bool
{
    return preg_match('/^[a-z]{2,3}(-[A-Z][a-z]{3})?\z/', $lang) === 1;
}

/** El aviso de un código de idioma que no está en idiomas.json: lo dan igual el validador de citas y el del registro. */
function mensajeDeIdiomaDesconocido(mixed $idioma): string
{
    return 'idioma desconocido «' . valorEnMensaje($idioma) . '» (código de 3 letras, ver datos/estaticos/idiomas.json).';
}

/**
 * Los idiomas de datos/estaticos/idiomas.json, por su código de 3 letras.
 *
 * @return array<string, array<string, mixed>>
 * @throws RuntimeException|JsonException si el archivo no se puede leer o no tiene esa forma
 */
function leerIdiomas(): array
{
    $lista = leerJson(DATOS_ESTATICOS . '/idiomas.json')['idiomas'] ?? null;
    if (!is_array($lista) || !array_is_list($lista)) {
        throw new RuntimeException('datos/estaticos/idiomas.json: «idiomas» debe ser una lista.');
    }
    foreach ($lista as $i => $idioma) {
        if (!is_array($idioma) || !esTextoNoVacio($idioma['codigo'] ?? null) || !esTextoNoVacio($idioma['codigo2'] ?? null)) {
            throw new RuntimeException('datos/estaticos/idiomas.json: el idioma ' . ($i + 1) . ' necesita codigo y codigo2 (texto).');
        }
    }
    return array_column($lista, null, 'codigo');
}

/**
 * El valor de lang= de un grupo de ejemplos.json (su campo «html»), ya comprobado.
 *
 * @param array<string, mixed> $grupoDeEjemplos
 * @throws RuntimeException si no es un valor válido para lang
 */
function langDelGrupoDeEjemplos(array $grupoDeEjemplos): string
{
    $lang = (string) $grupoDeEjemplos['html'];
    if (!esLangValido($lang)) {
        throw new RuntimeException("datos/estaticos/ejemplos.json: «{$lang}» no es un valor válido para lang (por ejemplo es, o zh-Hans).");
    }
    return $lang;
}

/** Una escritura ISO 15924: cuatro letras, la primera en mayúscula (Hans, Latn). */
function esEscrituraValida(mixed $escritura): bool
{
    return is_string($escritura) && preg_match('/^[A-Z][a-z]{3}\z/', $escritura) === 1;
}
