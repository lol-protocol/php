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
 * @param array<string, mixed> $paleta
 * @return array<string, array<string, mixed>> las categorías por código
 */
function categoriasPorCodigo(array $paleta): array
{
    return array_column($paleta['categorias'], null, 'codigo');
}
