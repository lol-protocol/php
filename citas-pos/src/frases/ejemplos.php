<?php

declare(strict_types=1);

/** Leer datos/estaticos/ejemplos.json (las frases de prueba, que NO son citas) comprobando su forma. */

/**
 * Lo que leen render.php, prototipo.php, segundo-etiquetador.php y comprobar-revisiones.php de ejemplos.json: no juzga las
 * palabras (eso lo hace piezasDeFrase() al dibujar), solo que cada grupo y cada frase tengan la forma que esos scripts
 * dan por hecha, para que un archivo mal editado salga como un error con su ruta y no como un aviso de PHP.
 *
 * @return array{aviso: string, ejemplos: list<array{idioma: string, html: string, nombre: string, frases: list<array{id: string, texto: string, palabras: list<array{string, string}>}>}>}
 * @throws RuntimeException|JsonException si el archivo no se puede leer o no tiene esa forma
 */
function leerEjemplos(): array
{
    $datos = leerJson(DATOS_ESTATICOS . '/ejemplos.json');
    $grupos = $datos['ejemplos'] ?? null;
    if (!is_string($datos['aviso'] ?? null) || !is_array($grupos) || !array_is_list($grupos)) {
        throw new RuntimeException('datos/estaticos/ejemplos.json: debe tener «aviso» (texto) y «ejemplos» (una lista de grupos).');
    }
    foreach ($grupos as $i => $grupo) {
        $donde = 'datos/estaticos/ejemplos.json: el grupo ' . ($i + 1);
        if (!is_array($grupo) || !is_string($grupo['idioma'] ?? null) || !is_string($grupo['html'] ?? null) || !is_string($grupo['nombre'] ?? null)
            || !is_array($grupo['frases'] ?? null) || !array_is_list($grupo['frases'])) {
            throw new RuntimeException("$donde necesita idioma, html y nombre (texto) y frases (una lista).");
        }
        foreach ($grupo['frases'] as $j => $frase) {
            if (!is_array($frase) || !is_string($frase['id'] ?? null) || !is_string($frase['texto'] ?? null) || !sonParesDeEtiqueta($frase['palabras'] ?? null)) {
                throw new RuntimeException("$donde, la frase " . ($j + 1) . ' necesita id y texto (texto) y palabras (una lista de pares [palabra, categoría]).');
            }
        }
    }
    return $datos;
}
