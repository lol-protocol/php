<?php

declare(strict_types=1);

/**
 * Baja el texto de una fuente (una página de Wikisource, el OCR de un escaneo de archive.org…) con reintentos y deja
 * su huella, para que verificar una cita se pueda repetir. No esquiva ningún bloqueo: si el sitio responde con el
 * desafío de un servicio anti-bots, sale con 2 y lo dice.
 *
 *   php citas-pos/bin/bajar-fuente.php <url> --destino=<archivo> [--intentos=4] [--espera=20] [--buscar=<texto>]
 *
 * - Solo https:// (y http:// hacia 127.0.0.1 o localhost, para las pruebas).
 * - Reintenta los cortes de conexión, el 429 y el 503, esperando --espera segundos por intento (o lo que pida
 *   Retry-After, con tope de 120).
 * - Escribe el cuerpo en --destino y muestra el estado, el tamaño y el SHA-256: ese hash es la prueba de qué se leyó.
 * - Con --buscar muestra hasta 5 líneas que contienen el texto (sin distinguir saltos de línea), con su número.
 *
 * Códigos de salida: 0 bien, 1 error de uso o de red, 2 bloqueo anti-bots.
 */

require_once __DIR__ . '/../src/cargar.php';

const SALIDA_BLOQUEO = 2;

/** @param list<string> $argv */
function main(array $argv): int
{
    $url = null;
    $opciones = ['destino' => null, 'intentos' => '4', 'espera' => '20', 'buscar' => null];
    foreach (array_slice($argv, 1) as $argumento) {
        if (preg_match('/^--(destino|intentos|espera|buscar)=(.*)\z/su', $argumento, $coincidencia) === 1) {
            $opciones[$coincidencia[1]] = $coincidencia[2];
        } elseif ($url === null && !str_starts_with($argumento, '--')) {
            $url = $argumento;
        } else {
            fwrite(STDERR, "Argumento desconocido: $argumento\n");
            return 1;
        }
    }
    if ($url === null || !esTextoNoVacio($opciones['destino'])) {
        fwrite(STDERR, "Uso: bajar-fuente.php <url> --destino=<archivo> [--intentos=4] [--espera=20] [--buscar=<texto>]\n");
        return 1;
    }
    if (!esUrlPermitida($url)) {
        fwrite(STDERR, "La url debe ser https:// (o http:// hacia 127.0.0.1 o localhost): $url\n");
        return 1;
    }
    foreach (['intentos', 'espera'] as $nombre) {
        if (!ctype_digit((string) $opciones[$nombre]) || (int) $opciones[$nombre] < ($nombre === 'intentos' ? 1 : 0)) {
            fwrite(STDERR, "--$nombre debe ser un entero" . ($nombre === 'intentos' ? ' de 1 o más' : '') . ".\n");
            return 1;
        }
    }

    try {
        [$estado, $cuerpo] = descargarConReintentos($url, (int) $opciones['intentos'], (int) $opciones['espera'], static fn (string $aviso) => fwrite(STDERR, "$aviso\n"));
    } catch (BloqueoAntibotsException $e) {
        fwrite(STDERR, 'BLOQUEO  ' . $e->getMessage() . "\n");
        return SALIDA_BLOQUEO;
    } catch (RuntimeException $e) {
        fwrite(STDERR, 'ERROR  ' . $e->getMessage() . "\n");
        return 1;
    }

    $destino = (string) $opciones['destino'];
    if (@file_put_contents($destino, $cuerpo) === false) {
        fwrite(STDERR, "ERROR  no se pudo escribir $destino\n");
        return 1;
    }
    printf("estado %d, %d bytes, sha256 %s, guardado en %s\n", $estado, strlen($cuerpo), hash('sha256', $cuerpo), $destino);

    if (esTextoNoVacio($opciones['buscar'])) {
        $halladas = lineasConTexto($cuerpo, (string) $opciones['buscar']);
        foreach ($halladas as [$numero, $linea]) {
            printf("  línea %d: %s\n", $numero, $linea);
        }
        echo $halladas === [] ? "  «{$opciones['buscar']}» no aparece línea a línea (puede estar partido entre dos).\n" : '';
    }
    return 0;
}

exit(main($argv));
