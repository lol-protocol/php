<?php

declare(strict_types=1);

/**
 * Baja el texto de una fuente (una página de Wikisource, el OCR de un escaneo de archive.org…) con reintentos y deja
 * su huella, para que verificar una cita se pueda repetir. No esquiva ningún bloqueo: si el sitio responde con el
 * desafío de un servicio anti-bots, sale con 2 y lo dice.
 *
 *   php citas-pos/bin/bajar-fuente.php <url> --destino=<archivo> [--intentos=4] [--espera=20] [--buscar=<texto>]
 *
 * - Solo https:// (y http:// hacia 127.0.0.1 o localhost, para las pruebas). Las redirecciones se siguen a mano, hasta 5,
 *   y cada destino se comprueba igual: no se baja de https a http ni se sale hacia una url no permitida.
 * - Reintenta los cortes de conexión, el 429 y el 503, esperando --espera segundos por intento (o lo que pida
 *   Retry-After, con tope de 120).
 * - Escribe el cuerpo en --destino y muestra el estado, el tamaño y el SHA-256: ese hash es la prueba de qué se leyó.
 * - Con --buscar muestra hasta 5 líneas que contienen el texto (sin distinguir saltos de línea), con su número.
 *
 * Códigos de salida: 0 bien, 1 error de uso o de red, 2 bloqueo anti-bots.
 */

require_once __DIR__ . '/../src/cargar.php';

const SALIDA_BLOQUEO = 2;

/**
 * @param list<string> $argv
 * @return array{url: string, destino: string, intentos: int, espera: int, buscar: string|null}
 * @throws InvalidArgumentException con el mensaje de uso o del argumento que no vale (la salida es 1)
 */
function leerArgumentosDeBajarFuente(array $argv): array
{
    $url = null;
    $opciones = ['destino' => null, 'intentos' => '4', 'espera' => '20', 'buscar' => null];
    foreach (array_slice($argv, 1) as $argumento) {
        if (preg_match('/^--(destino|intentos|espera|buscar)=(.*)\z/su', $argumento, $coincidencia) === 1) {
            $opciones[$coincidencia[1]] = $coincidencia[2];
        } elseif ($url === null && !str_starts_with($argumento, '--')) {
            $url = $argumento;
        } else {
            throw argumentoDesconocido($argumento);
        }
    }
    if ($url === null || !esTextoNoVacio($opciones['destino'])) {
        throw new InvalidArgumentException('Uso: bajar-fuente.php <url> --destino=<archivo> [--intentos=4] [--espera=20] [--buscar=<texto>]');
    }
    if (!esUrlPermitida($url)) {
        throw new InvalidArgumentException("La url debe ser https:// (o http:// hacia 127.0.0.1 o localhost): $url");
    }
    foreach (['intentos' => 1, 'espera' => 0] as $nombre => $minimo) {
        if (!ctype_digit((string) $opciones[$nombre]) || (int) $opciones[$nombre] < $minimo) {
            throw new InvalidArgumentException("--$nombre debe ser un entero" . ($minimo === 1 ? ' de 1 o más' : '') . '.');
        }
    }
    return [
        'url' => $url, 'destino' => (string) $opciones['destino'], 'intentos' => (int) $opciones['intentos'],
        'espera' => (int) $opciones['espera'], 'buscar' => esTextoNoVacio($opciones['buscar']) ? (string) $opciones['buscar'] : null,
    ];
}

/** Muestra hasta 5 líneas de $cuerpo que contienen $texto, o avisa de que no aparece. */
function mostrarBusqueda(string $cuerpo, string $texto): void
{
    $halladas = lineasConTexto($cuerpo, $texto);
    foreach ($halladas as [$numero, $linea]) {
        printf("  línea %d: %s\n", $numero, $linea);
    }
    echo $halladas === [] ? "  «{$texto}» no aparece línea a línea (puede estar partido entre dos).\n" : '';
}

/** @param list<string> $argv */
function main(array $argv): int
{
    try {
        $opciones = leerArgumentosDeBajarFuente($argv);
    } catch (InvalidArgumentException $e) {
        return salirConError($e);
    }

    try {
        [$estado, $cuerpo] = descargarConReintentos($opciones['url'], $opciones['intentos'], $opciones['espera'], static function (string $aviso): void {
            fwrite(STDERR, "$aviso\n");
        });
    } catch (BloqueoAntibotsException $e) {
        fwrite(STDERR, 'BLOQUEO  ' . $e->getMessage() . "\n");
        return SALIDA_BLOQUEO;
    } catch (RuntimeException $e) {
        return salirConError($e);
    }

    $destino = $opciones['destino'];
    if (@file_put_contents($destino, $cuerpo) === false) {
        avisarError("no se pudo escribir $destino");
        return 1;
    }
    printf("estado %d, %d bytes, sha256 %s, guardado en %s\n", $estado, strlen($cuerpo), hash('sha256', $cuerpo), $destino);

    if ($opciones['buscar'] !== null) {
        mostrarBusqueda($cuerpo, $opciones['buscar']);
    }
    return 0;
}

exit(main($argv));
