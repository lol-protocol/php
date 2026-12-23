<?php

declare(strict_types=1);

use ParsingFbInMas\Detector;
use ParsingFbInMas\Perfil;

/** Una página con esa dirección y ese título, y siempre con el mismo texto; sin revisión de marcas. */
function paginaConTexto(string $url, string $titulo): Perfil
{
    return Detector::analizar(
        '<link rel="canonical" href="' . $url . '"><meta property="og:title" content="' . $titulo . '"><meta property="og:description" content="TEXTO DE LA PAGINA">',
        null,
        false
    );
}

/**
 * Una persona de Wikidata con lugares y parientes sin nombre.
 *
 * @return array<string, mixed>
 */
function fichaDeWikidata(): array
{
    return ['red' => 'wikidata', 'url' => 'https://www.wikidata.org/wiki/Q1', 'usuario' => 'Q1', 'nombre' => 'Fulana', 'lugar_nacimiento' => 'Q2887',
        'lugar_muerte' => 'Q99999', 'avisos' => [], 'parientes' => [
            ['relacion' => 'padre', 'nombre' => null, 'id' => 'Q2'],
            ['relacion' => 'hijo', 'nombre' => null, 'id' => 'Q3'],
            ['relacion' => 'cónyuge', 'nombre' => null, 'id' => 'Q7'],
            ['relacion' => 'madre', 'nombre' => null, 'id' => 'Q555'],
        ]];
}

/** Escribe a.jsonl y b.jsonl: la misma persona fallecida, según WikiTree y según Find a Grave. */
function escribirPareja(string $carpeta): void
{
    foreach (['a' => 'wikitree', 'b' => 'findagrave'] as $archivo => $red) {
        $perfil = Detector::analizar(muestra($red))->aArreglo();
        file_put_contents("$carpeta/$archivo.jsonl", json_encode($perfil, JSON_UNESCAPED_UNICODE) . "\n");
    }
}

/** Escribe generado.jsonl, con tres perfiles, y purga.txt, que excluye al primero. */
function escribirGenerado(string $carpeta): void
{
    file_put_contents("$carpeta/generado.jsonl", implode("\n", [
        '{"red":"facebook","usuario":"ana.ejemplo","url":"https://www.facebook.com/ana.ejemplo"}',
        '{"red":"twitter","usuario":"danaejemplo","url":"https://x.com/danaejemplo"}',
        '{"red":"twitter","usuario":"otra","url":"https://x.com/otra"}',
    ]) . "\n");
    file_put_contents("$carpeta/purga.txt", "facebook:ana.ejemplo\n");
}
