<?php

declare(strict_types=1);

use SistemaNuevo\Estadisticas\ClienteEstadisticas;
use SistemaNuevo\Estadisticas\Universo;

/** Qué vuelve a pedir ClienteEstadisticas cuando unos tipos responden y otros no. */
$todos = new Universo(null, 0, 150, 'all', null);
$registro = (string) tempnam(sys_get_temp_dir(), 'estadisticas');
// Varios procesos: con uno solo, el pedido colgado dejaría esperando también a los demás.
$servidor = levantar_servidor_php(
    __DIR__ . '/estadisticas-inestables-router.php',
    ['REGISTRO' => $registro, 'PHP_CLI_SERVER_WORKERS' => '4']
);
$pedidos = static fn (): array => array_count_values(file($registro, FILE_IGNORE_NEW_LINES) ?: []);

try {
    $cliente = new ClienteEstadisticas("http://127.0.0.1:{$servidor['puerto']}");

    $resultado = $cliente->statsVarios(['login', 'cortado'], $todos);
    assert_igual(7, $resultado['cortado']['count'] ?? null, 'ClienteEstadisticas: una respuesta 200 cortada a la mitad se vuelve a pedir');
    assert_igual(['cortado' => 2, 'login' => 1], (static function (array $p): array { ksort($p); return $p; })($pedidos()), 'ClienteEstadisticas: solo se reintenta el tipo que falló');

    $inicio = microtime(true);
    $resultado = $cliente->statsVarios(['login', 'colgado'], $todos);
    $duracionMs = (microtime(true) - $inicio) * 1000;
    assert_igual(7, $resultado['login']['count'] ?? null, 'ClienteEstadisticas: un tipo colgado no afecta a los que respondieron');
    assert_igual(null, $resultado['colgado'], 'ClienteEstadisticas: el tipo colgado queda en null');
    assert_igual(1, $pedidos()['colgado'], 'ClienteEstadisticas: un tipo que agotó el timeout no se vuelve a pedir');
    // Un timeout son ~3 s; con el reintento eran ~6 s.
    assert_verdadero($duracionMs < 4500, "ClienteEstadisticas: un tipo colgado cuesta un solo timeout (tardó {$duracionMs}ms)");
} finally {
    detener_servidor_php($servidor);
    unlink($registro);
}
