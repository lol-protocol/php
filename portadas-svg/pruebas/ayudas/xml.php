<?php

declare(strict_types=1);

/** XML de las pruebas: lo que se lee de un SVG y qué tan bien formado está. */

/** Carga un archivo como XML y falla si no está bien formado. */
function documentoXml(string $ruta): DOMDocument
{
    $doc = new DOMDocument();
    verdadero($doc->load($ruta), "$ruta no es XML válido");

    return $doc;
}

/** Carga un texto como XML y falla si no está bien formado. */
function documentoDeTexto(string $xml, string $nombre): DOMDocument
{
    $doc = new DOMDocument();
    verdadero($doc->loadXML($xml), "$nombre no es XML válido");

    return $doc;
}

/** El cuerpo de un dibujo (lo de dentro de un `<svg>`) como XML, y falla si no está bien formado. */
function documentoDeDibujo(string $cuerpo): DOMDocument
{
    return documentoDeTexto('<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">' . $cuerpo . '</svg>', 'el dibujo');
}

/** Texto de la primera etiqueta de ese nombre en un documento XML, o vacío si no hay. */
function textoDe(DOMDocument $doc, string $etiqueta): string
{
    $nodo = $doc->getElementsByTagName($etiqueta)->item(0);

    return $nodo === null ? '' : $nodo->textContent;
}
