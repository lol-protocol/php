<?php

declare(strict_types=1);

/** Las reglas de una ficha de cita: sus estados, sus campos y el largo permitido (docs/CRITERIOS.md). */

const ESTADOS_DE_CITA = ['sin-verificar', 'verificada', 'descartada'];
const CAMPOS_DE_CITA = ['id', 'idioma', 'texto', 'autor', 'fallecimiento', 'obra', 'ubicacion', 'edicion', 'fuentes', 'dominio_publico', 'tema', 'etiquetas', 'estado'];
const MINIMO_DE_PALABRAS = 6;
const MAXIMO_DE_PALABRAS = 20;
/** Las categorías de las etiquetas que no son una palabra (no cuentan para el largo). */
const CATEGORIAS_SIN_PALABRA = ['PUNCT', 'SYM'];

/** Las palabras de un texto con espacios: los trozos que llevan alguna letra o cifra (un «—» suelto no es una palabra). */
function palabrasConEspacios(string $texto): int
{
    $trozos = preg_split('/\s+/u', $texto) ?: [];
    return count(array_filter($trozos, static fn (string $trozo): bool => preg_match('/[\p{L}\p{N}]/u', $trozo) === 1));
}

/**
 * Cuántas palabras tiene el texto de la cita, o null si en ese idioma no se puede contar.
 *
 * En los idiomas con espacios son los trozos separados por espacios que llevan letras o cifras. En los que no
 * separan las palabras (datos/estaticos/idiomas.json: sin_espacios) un texto entero sería «una palabra»: se cuentan las
 * etiquetas que no son puntuación (la segmentación que ya hizo quien etiquetó) y, si aún no hay etiquetas, las
 * palabras que separa intl; sin ninguna de las dos, null.
 *
 * @param array<string, mixed> $cita
 * @param array<string, mixed> $idioma
 */
function contarPalabras(array $cita, array $idioma): ?int
{
    $texto = trim((string) $cita['texto']);
    if (empty($idioma['sin_espacios'])) {
        return palabrasConEspacios($texto);
    }
    $etiquetas = $cita['etiquetas'] ?? null;
    if (is_array($etiquetas) && $etiquetas !== []) {
        return count(array_filter($etiquetas, static fn (mixed $par): bool => is_array($par) && is_string($par[1] ?? null) && !in_array($par[1], CATEGORIAS_SIN_PALABRA, true)));
    }
    if (class_exists(IntlBreakIterator::class)) {
        $cortador = IntlBreakIterator::createWordInstance($idioma['codigo2']);
        $cortador->setText($texto);
        $cantidad = 0;
        while ($cortador->next() !== IntlBreakIterator::DONE) {
            if ($cortador->getRuleStatus() >= IntlBreakIterator::WORD_NONE_LIMIT) {
                $cantidad++;
            }
        }
        return $cantidad;
    }
    return null;
}
