<?php

declare(strict_types=1);

// Lo que comparten las pruebas del panel: comprobar, pedir por HTTP y leer el aviso y el token de la página.

function comprobar(string $nombre, bool $ok, string $detalle = ''): void
{
    global $fallos, $pasadas;
    if ($ok) {
        $pasadas++;
        return;
    }
    $fallos++;
    echo "FALLA: $nombre" . ($detalle !== '' ? " ($detalle)" : '') . "\n";
}

/**
 * Pide una URL y devuelve estado, cuerpo, cookies que el servidor manda y la redirección.
 *
 * @param array<string, string> $cookies
 * @param array<string, string> $formulario
 * @return array{estado: int, cuerpo: string, cookies: array<string, string>, ubicacion: string}
 */
function pedir(string $url, string $metodo = 'GET', array $cookies = [], array $formulario = []): array
{
    $cabeceras = [];
    if ($cookies !== []) {
        $partes = [];
        foreach ($cookies as $k => $v) {
            $partes[] = "$k=$v";
        }
        $cabeceras[] = 'Cookie: ' . implode('; ', $partes);
    }
    $contenido = '';
    if ($metodo === 'POST') {
        $cabeceras[] = 'Content-Type: application/x-www-form-urlencoded';
        $contenido = http_build_query($formulario);
    }
    $ctx = stream_context_create(['http' => [
        'method' => $metodo,
        'header' => implode("\r\n", $cabeceras),
        'content' => $contenido,
        'ignore_errors' => true,
        'follow_location' => 0,
        'timeout' => 10,
    ]]);
    $cuerpo = (string) @file_get_contents($url, false, $ctx);
    $respuesta = ['estado' => 0, 'cuerpo' => $cuerpo, 'cookies' => [], 'ubicacion' => ''];
    foreach ($http_response_header ?? [] as $linea) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $linea, $m)) {
            $respuesta['estado'] = (int) $m[1];
        } elseif (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $linea, $m)) {
            $respuesta['cookies'][$m[1]] = $m[2];
        } elseif (preg_match('/^Location:\s*(.+)$/i', $linea, $m)) {
            $respuesta['ubicacion'] = trim($m[1]);
        }
    }
    return $respuesta;
}

/** Aviso que el panel guardó para mostrar en la siguiente página (el texto va escapado). */
function aviso(string $html): string
{
    if (preg_match('/<p class="aviso">(.*?)<\/p>/s', $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return '';
}

function csrf(string $html): string
{
    return preg_match('/name="csrf" value="([0-9a-f]+)"/', $html, $m) ? $m[1] : '';
}
