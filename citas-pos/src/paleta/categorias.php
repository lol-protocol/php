<?php

declare(strict_types=1);

/** Las 17 categorías gramaticales de Universal Dependencies (UPOS). */
const UPOS = ['ADJ', 'ADP', 'ADV', 'AUX', 'CCONJ', 'DET', 'INTJ', 'NOUN', 'NUM', 'PART', 'PRON', 'PROPN', 'PUNCT', 'SCONJ', 'SYM', 'VERB', 'X'];

/** De la marca de un grupo (datos/estaticos/paleta.json) al valor de text-decoration-style. */
const ESTILO_DE_MARCA = [
    'subrayado' => 'solid',
    'ondulado' => 'wavy',
    'punteado' => 'dotted',
    'discontinuo' => 'dashed',
    'ninguna' => 'none',
];

/** Matrices de Machado, Oliveira y Fernandes (2009), severidad 1,0, para simular el daltonismo. */
const DALTONISMO = [
    'protanopia' => ['nombre' => 'Protanopía', 'matriz' => [[0.152286, 1.052583, -0.204868], [0.114503, 0.786281, 0.099216], [-0.003882, -0.048116, 1.051998]]],
    'deuteranopia' => ['nombre' => 'Deuteranopía', 'matriz' => [[0.367322, 0.860646, -0.227968], [0.280085, 0.672501, 0.047413], [-0.011820, 0.042940, 0.968881]]],
    'tritanopia' => ['nombre' => 'Tritanopía', 'matriz' => [[1.255528, -0.076749, -0.178779], [-0.078411, 0.930809, 0.147602], [0.004733, 0.691367, 0.303900]]],
];

/**
 * La paleta de datos/estaticos/paleta.json, con la forma que dan por hecha los demás: fondo, grupos y categorías con
 * los campos de texto que se usan. Lo que dicen los datos (colores, marcas, las 17 categorías) lo juzga
 * erroresDeEstructuraDePaleta(); quien genera algo (render.php, prototipo.php) lee con leerPaletaValida().
 *
 * @return array<string, mixed>
 * @throws RuntimeException|JsonException si el archivo no se puede leer o no tiene esa forma
 */
function leerPaleta(): array
{
    $paleta = leerJson(DATOS_ESTATICOS . '/paleta.json');
    $problema = static function (string $que): never {
        throw new RuntimeException("datos/estaticos/paleta.json: $que.");
    };
    $textosDe = static fn (mixed $objeto, array $campos): bool => is_array($objeto) && array_filter($campos, static fn (string $campo): bool => !is_string($objeto[$campo] ?? null)) === [];

    if (!$textosDe($paleta['fondo'] ?? null, ['claro', 'oscuro'])) {
        $problema('«fondo» debe ser un objeto con «claro» y «oscuro» de texto');
    }
    if (!is_array($paleta['grupos'] ?? null)) {
        $problema('«grupos» debe ser un objeto');
    }
    foreach ($paleta['grupos'] as $id => $grupo) {
        if (!$textosDe($grupo, ['nombre', 'marca'])) {
            $problema("el grupo $id necesita «nombre» y «marca» de texto");
        }
    }
    if (!is_array($paleta['categorias'] ?? null) || !array_is_list($paleta['categorias'])) {
        $problema('«categorias» debe ser una lista');
    }
    foreach ($paleta['categorias'] as $indice => $categoria) {
        if (!$textosDe($categoria, ['codigo', 'nombre', 'grupo', 'claro', 'oscuro'])) {
            $problema('la categoría ' . ($indice + 1) . ' necesita «codigo», «nombre», «grupo», «claro» y «oscuro» de texto');
        }
    }
    return $paleta;
}

/**
 * @param array<string, mixed> $paleta
 * @return array<string, array<string, mixed>> las categorías por código
 */
function categoriasPorCodigo(array $paleta): array
{
    return array_column($paleta['categorias'], null, 'codigo');
}
