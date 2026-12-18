<?php

declare(strict_types=1);

require_once __DIR__ . '/interruptores-fixture.php';

// --- De extremo a extremo: publico/index.php con una sesión fabricada (sin base de datos) -------------------------------

$sesiones = "$base/sesiones";
mkdir($sesiones, 0775, true);
file_put_contents("$sesiones/sess_pruebainterruptores01", 'username|s:3:"ana";csrf_token|s:6:"abcdef";');
$router = "$base/router.php";
file_put_contents($router, "<?php\nini_set('session.save_path', (string) getenv('SESIONES_DIR'));\nrequire (string) getenv('INDEX_PHP');\n");
$vivo = $interruptores('vivo', []);

$servidor = levantar_servidor_php($router, [
    'BACKOFFICE_INTERRUPTORES' => $vivo,
    'SESIONES_DIR' => $sesiones,
    'INDEX_PHP' => (string) realpath(__DIR__ . '/../../servidor-php/publico/index.php'),
]);
try {
    /** @return array{estado:int,cuerpo:array<string,mixed>} */
    $pedir = function (string $ruta, bool $conSesion = true) use ($servidor): array {
        $contexto = stream_context_create(['http' => [
            'method' => 'GET',
            'header' => $conSesion ? "Cookie: PHPSESSID=pruebainterruptores01\r\n" : '',
            'ignore_errors' => true,
            'timeout' => 15,
        ]]);
        $url = "http://127.0.0.1:{$servidor['puerto']}$ruta";
        if (function_exists('http_get_last_response_headers')) {
            $crudo = (string) @file_get_contents($url, false, $contexto);
            $cabeceras = http_get_last_response_headers() ?? [];
        } else {
            // Antes de PHP 8.4 las cabeceras vienen en la variable mágica, que PHP 8.5 avisa como obsoleta con solo ver
            // el nombre al compilar: por eso vive en un archivo que solo se carga donde todavía hace falta.
            require_once __DIR__ . '/leer-http-antiguo.php';
            [$crudo, $cabeceras] = leer_http_antiguo($url, $contexto);
        }
        $estado = 0;
        foreach ($cabeceras as $linea) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $linea, $m) === 1) {
                $estado = (int) $m[1];
            }
        }
        $cuerpo = json_decode($crudo, true);
        return ['estado' => $estado, 'cuerpo' => is_array($cuerpo) ? $cuerpo : []];
    };
    $guardarEstado = static function (array $estado) use ($vivo): void {
        file_put_contents("$vivo/var/estado.json", json_encode($estado, JSON_THROW_ON_ERROR));
    };
    $cortadaPorInterruptor = static fn (array $r): bool => in_array($r['cuerpo']['codigo'] ?? null, ['funcion_apagada', 'funcion_no_disponible', 'interruptores_ilegibles'], true);

    $guardarEstado([]);
    $r = $pedir('/api/session');
    assert_igual([200, true], [$r['estado'], $r['cuerpo']['authenticated'] ?? null], 'interruptores (index.php): la sesión fabricada vale');
    $r = $pedir('/api/kpis');
    assert_verdadero(!$cortadaPorInterruptor($r), 'interruptores (index.php): con el estado de fábrica, /api/kpis llega a su función (sin base de datos falla ahí, no en el interruptor)');

    $guardarEstado(['gen.backoffice:kpis' => false]);
    $r = $pedir('/api/kpis');
    assert_igual([404, 'funcion_apagada'], [$r['estado'], $r['cuerpo']['codigo'] ?? null], 'interruptores (index.php): KPIs apagado -> 404 funcion_apagada');
    assert_verdadero(!$cortadaPorInterruptor($pedir('/api/alerts')), 'interruptores (index.php): las alertas siguen');

    $guardarEstado(['gen.backoffice' => false]);
    $r = $pedir('/api/users');
    assert_igual([404, 'funcion_apagada'], [$r['estado'], $r['cuerpo']['codigo'] ?? null], 'interruptores (index.php): backoffice apagado -> /api/users responde 404');
    $r = $pedir('/api/session');
    assert_igual([200, true], [$r['estado'], $r['cuerpo']['authenticated'] ?? null], 'interruptores (index.php): session sigue respondiendo con el backoffice apagado');

    $r = $pedir('/api/kpis', false);
    assert_igual([401, 'no_autenticado'], [$r['estado'], $r['cuerpo']['codigo'] ?? null], 'interruptores (index.php): sin sesión responde 401 antes que cualquier interruptor');

    file_put_contents("$vivo/var/estado.json", '{no es json');
    $r = $pedir('/api/kpis');
    assert_igual([503, 'interruptores_ilegibles'], [$r['estado'], $r['cuerpo']['codigo'] ?? null], 'interruptores (index.php): un estado dañado corta con 503');
} finally {
    detener_servidor_php($servidor);
}
