<?php

declare(strict_types=1);

/**
 * Lo que comparten bajar-fuente.php y revisar-auto.php: cómo decidir si una descarga se reintenta, cómo se
 * reconoce un bloqueo anti-bots (que no se esquiva) y cómo se compara un texto con un extracto guardado.
 */

require_once __DIR__ . '/comun.php';

/** Cómo se identifica el cliente: dice lo que es, sin imitar un navegador. */
const AGENTE = 'citas-pos-verificacion/1.0 (comprobacion de citas; repositorio lol-protocol/php)';

/** Más que esto no se espera entre dos intentos, aunque el sitio pida más en Retry-After. */
const ESPERA_MAXIMA = 120;

/**
 * Las cabeceras de una respuesta HTTP ($http_response_header) como mapa en minúsculas, y su código de estado.
 *
 * @param list<string> $lineas
 * @return array{int, array<string, string>}
 */
function leerCabeceras(array $lineas): array
{
    $estado = 0;
    $cabeceras = [];
    foreach ($lineas as $l) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $l, $m) === 1) {
            $estado = (int) $m[1]; // con redirecciones hay varias: vale la última
            $cabeceras = [];
        } elseif (str_contains($l, ':')) {
            [$k, $v] = explode(':', $l, 2);
            $cabeceras[mb_strtolower(trim($k))] = trim($v);
        }
    }
    return [$estado, $cabeceras];
}

/** ¿Es el desafío de un servicio anti-bots (Cloudflare)? Si lo es, no se reintenta ni se esquiva. */
function esBloqueoAntibots(int $estado, array $cabeceras): bool
{
    if (isset($cabeceras['cf-mitigated'])) {
        return true;
    }
    return $estado === 403 && (str_contains(mb_strtolower($cabeceras['server'] ?? ''), 'cloudflare') || isset($cabeceras['cf-ray']));
}

/**
 * Qué hacer tras una respuesta: los segundos que se esperan antes del siguiente intento, o null si no hay que
 * reintentar (éxito, error definitivo o intentos agotados). 429 y 503 respetan Retry-After (con tope); el estado 0
 * es un corte de conexión (archive.org los da a ratos). El resto de los errores, incluido un 403, son definitivos.
 *
 * @param array<string, string> $cabeceras
 */
function esperaAntesDeReintentar(int $estado, array $cabeceras, int $intento, int $maximo, int $base): ?int
{
    if ($intento >= $maximo) {
        return null;
    }
    if ($estado === 0 || $estado === 429 || $estado === 503) {
        $pedida = isset($cabeceras['retry-after']) && ctype_digit($cabeceras['retry-after']) ? (int) $cabeceras['retry-after'] : 0;
        return min(ESPERA_MAXIMA, max($base * $intento, $pedida));
    }
    return null;
}

/** Un texto para compararlo: en NFC (si hay intl) y con todo espacio, salto de línea incluido, reducido a uno. */
function normalizarTexto(string $s): string
{
    if (class_exists(Normalizer::class)) {
        $s = Normalizer::normalize($s, Normalizer::FORM_C) ?: $s;
    }
    return trim(preg_replace('/\s+/u', ' ', $s) ?? $s);
}

/**
 * ¿Aparece el texto de la cita, exactamente y sin tocar la puntuación, en el extracto de la fuente? Solo se ignoran
 * los saltos de línea y los espacios repetidos: un verso partido en dos líneas sigue siendo el mismo verso.
 */
function contieneTexto(string $extracto, string $texto): bool
{
    $buscado = normalizarTexto($texto);
    return $buscado !== '' && str_contains(normalizarTexto($extracto), $buscado);
}
