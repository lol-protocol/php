<?php

declare(strict_types=1);

use SistemaNuevo\Auth\Proxy;

require_once __DIR__ . '/../../servidor-php/codigo/cargador.php';

// Las cabeceras X-Forwarded-* solo valen si las pone un proxy de la propia máquina.
$original = $_SERVER;
foreach ([
	['127.0.0.1', '9.9.9.9, 203.0.113.5', '203.0.113.5'],
	['::1', '2001:db8::1', '2001:db8::1'],
	['127.0.0.1', 'basura', '127.0.0.1'],
	['127.0.0.1', '', '127.0.0.1'],
	['198.51.100.7', '203.0.113.5', '198.51.100.7'],
] as [$origen, $reenviada, $esperada]) {
	$_SERVER = ['REMOTE_ADDR' => $origen, 'HTTP_X_FORWARDED_FOR' => $reenviada];
	assert_igual($esperada, Proxy::ipCliente(), "proxy: desde $origen con X-Forwarded-For '$reenviada'");
}
foreach ([
	[['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_PROTO' => 'https'], true],
	[['REMOTE_ADDR' => '198.51.100.7', 'HTTP_X_FORWARDED_PROTO' => 'https'], false],
	[['REMOTE_ADDR' => '198.51.100.7', 'HTTPS' => 'on'], true],
	[['REMOTE_ADDR' => '127.0.0.1', 'HTTPS' => 'off'], false],
] as [$servidor, $esperado]) {
	$_SERVER = $servidor;
	assert_igual($esperado, Proxy::esHttps(), 'proxy: https con ' . json_encode($servidor));
}
$_SERVER = $original;
