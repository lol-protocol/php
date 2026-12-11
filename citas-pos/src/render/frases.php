<?php

declare(strict_types=1);

/** Qué frases se dibujan: los ejemplos de prueba y las citas verificadas con texto y etiquetas revisados. */

/**
 * @param array<string, mixed> $ejemplos
 * @param array<string, mixed> $citas
 * @param array<string, mixed> $idiomas
 * @param array<string, true> $aprobadas elementos con revisión que aprueba (ver elementosAprobados())
 * @param list<string> $pendientes ids de citas verificadas a las que aún les falta revisión o etiquetas
 * @return list<array{carpeta: string, id: string, lang: string, texto: string, palabras: list<array{string, string}>, pie: array{string, string}|null}>
 */
function frasesParaGenerar(array $ejemplos, array $citas, array $idiomas, array $aprobadas, array &$pendientes): array
{
    $frases = [];
    foreach ($ejemplos['ejemplos'] as $grupoDeEjemplos) {
        if (!esLangValido((string) $grupoDeEjemplos['html'])) {
            throw new RuntimeException('datos/estaticos/ejemplos.json: «' . $grupoDeEjemplos['html'] . '» no es un valor válido para lang (por ejemplo es, o zh-Hans).');
        }
        foreach ($grupoDeEjemplos['frases'] as $frase) {
            $frases[] = ['carpeta' => 'ejemplos', 'id' => $frase['id'], 'lang' => $grupoDeEjemplos['html'], 'texto' => $frase['texto'], 'palabras' => $frase['palabras'], 'pie' => null];
        }
    }
    $codigosDeDosLetras = array_column($idiomas['idiomas'], 'codigo2', 'codigo');
    foreach ($citas['citas'] as $cita) {
        if ($cita['estado'] !== 'verificada') {
            continue;
        }
        // Una verificada sin etiquetas tampoco se puede dibujar: se avisa igual que la que espera revisión.
        if (!is_array($cita['etiquetas']) || !isset($aprobadas["{$cita['idioma']}|cita|{$cita['id']}"], $aprobadas["{$cita['idioma']}|etiquetas|{$cita['id']}"])) {
            $pendientes[] = $cita['id'];
            continue;
        }
        $lang = $codigosDeDosLetras[$cita['idioma']] . (isset($cita['escritura']) ? '-' . $cita['escritura'] : '');
        if (!esLangValido($lang)) {
            throw new RuntimeException("{$cita['id']}: «{$lang}» no es un valor válido para lang: revisa idioma y escritura.");
        }
        $frases[] = ['carpeta' => 'citas', 'id' => $cita['id'], 'lang' => $lang, 'texto' => $cita['texto'], 'palabras' => $cita['etiquetas'], 'pie' => [$cita['autor'], $cita['obra']]];
    }
    return $frases;
}
