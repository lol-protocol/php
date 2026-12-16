<?php

declare(strict_types=1);

namespace PortadasSvg\Cli;

/** El texto de `php bin/generar.php --help`: el uso, cada opción y los códigos de salida. */
final class Ayuda
{
    public const USO = <<<'TXT'
        Uso:
          php bin/generar.php libro.json [más.json ...] [--salida=carpeta]
          php bin/generar.php --lista=libros.csv [--lista=otra.csv ...] [libro.json ...] [--omitir-errores] [--trazos] [--extra=carpeta]
                              [--incremental] [--manifiesto] [--json] [--indice] [--salida=carpeta] [--interruptores=carpeta]
          php bin/generar.php --comprobar
          php bin/generar.php --help

        Cada libro escribe sus SVG en <salida>/<nombre del archivo>/ (o <salida>/<id>/ si viene de una
        lista CSV). La salida por defecto es salida/.
        --lista lee una fila por libro de un CSV en UTF-8 (ver README.md); si alguna fila tiene errores, los
        da todos juntos y no escribe nada. Con --omitir-errores, salta las filas malas, las avisa y escribe
        el resto.
        --trazos escribe el texto como contornos en vez de con la fuente incrustada: se ve igual en cualquier
        visor, pero el texto ya no se puede seleccionar ni buscar.
        --extra=carpeta usa los .json de esa carpeta (ver herramientas/glifos-extra.py) para las letras que las
        fuentes del proyecto no tienen; solo se dibujan con --trazos. Sin la opción, se buscan en datos/extra/.
        --incremental no vuelve a escribir los libros que no cambiaron desde la última vez (sus datos, el modo y el
        generador); sirve para editar una lista de cientos de libros por tandas.
        --manifiesto escribe <salida>/manifiesto.json con cada libro, sus archivos, tamaños y avisos.
        --indice escribe <salida>/indice.svg, una hoja con la portada de cada libro en miniatura (con su título y autor).
        --json imprime ese mismo manifiesto por la salida estándar, en lugar de una línea por libro: para usar el
        generador desde otro programa. Los avisos y los errores siguen saliendo como texto por la salida de errores.
        --interruptores=carpeta no escribe las piezas que el interruptor pos.portadas (de interruptores/) tiene apagadas.
        Sin esta opción no se lee nada de fuera; con ella, un error al leer el interruptor corta antes de escribir.
        --comprobar regenera ejemplos/entradas/*.json y falla si no coincide con ejemplos/salidas/normal/ (y con ejemplos/salidas/a-trazos/).

        Códigos de salida: 0 bien; 1 error al escribir; 2 uso incorrecto; 3 datos no válidos (un libro o una lista).
        TXT;
}
