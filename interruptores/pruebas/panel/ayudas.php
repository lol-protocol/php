<?php

declare(strict_types=1);

// Lo que comparten las pruebas del panel: pedir por HTTP, entrar, actuar como una persona y leer el aviso, el token y el estado.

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

/**
 * Envía el formulario de entrada. La respuesta trae en `cookies` la sesión de quien entró.
 *
 * @return array{estado: int, cuerpo: string, cookies: array<string, string>, ubicacion: string}
 */
function entrar(string $usuario, string $clave): array
{
    global $base;
    return pedir($base, 'POST', [], ['accion' => 'entrar', 'usuario' => $usuario, 'clave' => $clave]);
}

/** @param array<string, string> $sesion */
function verPanel(array $sesion): string
{
    global $base;
    return pedir($base, 'GET', $sesion)['cuerpo'];
}

/**
 * Envía una acción con la sesión dada y devuelve el panel que se ve después, con su aviso.
 *
 * @param array<string, string> $sesion
 * @param array<string, string> $campos
 */
function actuar(array $sesion, string $csrf, string $accion, array $campos = []): string
{
    global $base;
    pedir($base, 'POST', $sesion, ['accion' => $accion, 'csrf' => $csrf] + $campos);
    return verPanel($sesion);
}

/** Lo que quedó guardado de un interruptor en estado.json, o null si nadie lo ha cambiado. */
function guardado(string $ref): ?bool
{
    global $var;
    $estado = json_decode((string) @file_get_contents($var . '/estado.json'), true) ?: [];
    return $estado[$ref] ?? null;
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
