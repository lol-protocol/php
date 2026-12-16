<?php

declare(strict_types=1);

/**
 * Reparte el texto de una frase entre sus palabras etiquetadas, conservando los espacios.
 *
 * @param list<array{string, string}> $palabras
 * @return list<array{string, string|null}> trozos: [texto, categoría o null si es un espacio]
 */
function repartirFraseEnPalabras(string $id, string $texto, array $palabras): array
{
    $trozos = [];
    $cursor = 0;
    foreach ($palabras as [$forma, $categoria]) {
        $posicion = strpos($texto, $forma, $cursor);
        if ($posicion === false) {
            throw new RuntimeException("$id: la palabra «{$forma}» no aparece en el texto después de la posición $cursor.");
        }
        $entre = substr($texto, $cursor, $posicion - $cursor);
        if (trim($entre) !== '') {
            throw new RuntimeException("$id: hay texto sin etiquetar entre palabras: «{$entre}».");
        }
        if ($entre !== '') {
            $trozos[] = [$entre, null];
        }
        $trozos[] = [$forma, $categoria];
        $cursor = $posicion + strlen($forma);
    }
    if (trim(substr($texto, $cursor)) !== '') {
        throw new RuntimeException("$id: queda texto sin etiquetar al final: «" . substr($texto, $cursor) . '».');
    }
    return $trozos;
}

/**
 * Reparte una frase en piezas: los espacios y las palabras con su categoría.
 *
 * @param array<string, array<string, mixed>> $categorias las categorías por código
 * @param list<array{string, string}> $palabras
 * @return list<array{texto: string, codigo: string|null, categoria: array<string, mixed>|null}>
 */
function piezasDeFrase(array $categorias, string $id, string $texto, array $palabras): array
{
    $piezas = [];
    foreach (repartirFraseEnPalabras($id, $texto, $palabras) as [$trozo, $codigo]) {
        if ($codigo !== null && !isset($categorias[$codigo])) {
            throw new RuntimeException("$id: categoría desconocida $codigo.");
        }
        $piezas[] = ['texto' => $trozo, 'codigo' => $codigo, 'categoria' => $codigo === null ? null : $categorias[$codigo]];
    }
    return $piezas;
}
