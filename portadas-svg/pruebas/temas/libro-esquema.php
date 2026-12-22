<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Libro\EsquemaJson;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Libro\Lista\ColumnasDeLista;

/** Pruebas del esquema JSON del libro. */

return [
    'El esquema JSON del libro está al día y cubre los campos de los ejemplos' => function (): void {
        $esquema = EsquemaJson::construir();
        verdadero(EsquemaJson::texto() === file_get_contents(Rutas::esquema()), 'datos/esquema/libro.schema.json no está al día: corre php bin/esquema.php');
        igual(['titulo', 'autor'], $esquema['required']);
        $propiedades = array_keys(is_array($esquema['properties']) ? $esquema['properties'] : []);
        // Todo campo de la lista de libros (menos `id`, que sale del nombre del archivo, y los que van dentro de un objeto) está en el esquema.
        foreach (ColumnasDeLista::TEXTO as $columna) {
            verdadero(in_array($columna, $propiedades, true), "el esquema no tiene «{$columna}»");
        }
        foreach (['paginas', 'formato', 'sangrado_mm', 'solapas_mm', 'lomo_mm', 'grosor_hoja_mm', 'imagen_opacidad', 'colores', 'degradado', 'tema'] as $campo) {
            verdadero(in_array($campo, $propiedades, true), "el esquema no tiene «{$campo}»");
        }
        foreach (glob(Rutas::ejemplos(Rutas::raiz()) . '/*.json') ?: [] as $ruta) {
            $datos = json_decode((string) file_get_contents($ruta), true);
            verdadero(is_array($datos), $ruta);
            foreach (array_keys(is_array($datos) ? $datos : []) as $campo) {
                verdadero(in_array($campo, $propiedades, true), basename($ruta) . ": «{$campo}» no está en el esquema");
            }
        }
    },

    'El esquema acepta el formato con nombre en cualquier caja, como el lector' => function (): void {
        $patron = EsquemaJson::sinDistinguirMayusculas(['novela', 'a5', 'ebook']);
        foreach (['novela', 'Novela', 'NOVELA', 'a5', 'A5', 'eBook'] as $nombre) {
            verdadero(preg_match('/' . $patron . '/D', $nombre) === 1, "«{$nombre}» debe pasar el patrón");
            Libro::desdeArray('x', ['titulo' => 'T', 'autor' => 'A', 'formato' => $nombre, 'paginas' => 100]);
        }
        verdadero(preg_match('/' . $patron . '/D', 'folio') !== 1, '«folio» no es un formato');
    },
];
