<?php

declare(strict_types=1);

require_once __DIR__ . '/../../servidor-php/codigo/cargador.php';
use SistemaNuevo\Api\Consulta;
use SistemaNuevo\Api\Peticion;
use SistemaNuevo\Api\Respuestas;
// Los helpers que todos los endpoints comparten: cómo se serializa una respuesta, cómo se lee el cuerpo, y las
// dos exigencias de los endpoints que cambian estado (método y token CSRF). Cada uno tenía su copia en 4 o 9
// archivos; la bandera de json_encode, en particular, fue una inconsistencia real entre endpoints.
$ejecutar = function (callable $f): array {
    http_response_code(200);
    ob_start();
    $resultado = $f();
    return ['resultado' => $resultado, 'estado' => http_response_code(), 'salida' => (string) ob_get_clean()];
};

// api_responder: UTF-8 crudo, no escapado.
$r = $ejecutar(fn () => Respuestas::responder(['nombre' => 'probá', 'n' => 1]));
assert_igual('{"nombre":"probá","n":1}', $r['salida'], 'api_responder: serializa a JSON con el UTF-8 crudo');

// api_cuerpo_json: siempre un array, venga lo que venga.
assert_igual(['a' => 1], Peticion::cuerpoJson('{"a":1}'), 'cuerpo: un objeto JSON se lee como array');
assert_igual([], Peticion::cuerpoJson(''), 'cuerpo: un pedido sin cuerpo es []');
assert_igual([], Peticion::cuerpoJson('{}'), 'cuerpo: {} es []');
assert_igual([], Peticion::cuerpoJson('esto no es json'), 'cuerpo: un JSON mal formado es [], no un error');
assert_igual([], Peticion::cuerpoJson('123'), 'cuerpo: un JSON que no es objeto (número) es []');
assert_igual([], Peticion::cuerpoJson('"texto"'), 'cuerpo: un JSON que no es objeto (string) es []');
assert_igual([], Peticion::cuerpoJson('null'), 'cuerpo: null es []');
assert_igual(['x' => ['y' => 2]], Peticion::cuerpoJson('{"x":{"y":2}}'), 'cuerpo: respeta objetos anidados');

// api_exigir_metodo: deja pasar el método pedido y responde 405 con el resto.
$_SERVER['REQUEST_METHOD'] = 'POST';
$r = $ejecutar(fn () => Peticion::exigirMetodo('POST'));
assert_igual([true, 200, ''], [$r['resultado'], $r['estado'], $r['salida']], 'método: el método esperado pasa sin responder nada');
$r = $ejecutar(fn () => Peticion::exigirMetodo('DELETE'));
assert_igual([false, 405], [$r['resultado'], $r['estado']], 'método: otro método responde 405 y avisa que hay que cortar');
assert_igual('metodo_no_permitido', json_decode($r['salida'], true)['codigo'] ?? null, 'método: el 405 lleva su codigo');
foreach (['GET' => true, 'HEAD' => true, 'POST' => false, 'DELETE' => false] as $metodo => $pasa) {
    $_SERVER['REQUEST_METHOD'] = $metodo;
    http_response_code(200);
    $r = $ejecutar(fn () => Peticion::exigirLectura());
    assert_igual([$pasa, $pasa ? 200 : 405], [$r['resultado'], $r['estado']], "lectura: $metodo " . ($pasa ? 'pasa' : 'responde 405'));
}
unset($_SERVER['REQUEST_METHOD']);

// api_exigir_csrf: el token del header tiene que ser el de la sesión.
$_SESSION = ['csrf_token' => 'token-de-la-sesion'];
$_SERVER['HTTP_X_CSRF_TOKEN'] = 'token-de-la-sesion';
$r = $ejecutar(fn () => Peticion::exigirCsrf());
assert_igual([true, 200, ''], [$r['resultado'], $r['estado'], $r['salida']], 'csrf: el token de la sesión pasa sin responder nada');
$_SERVER['HTTP_X_CSRF_TOKEN'] = 'otro-token';
$r = $ejecutar(fn () => Peticion::exigirCsrf());
assert_igual([false, 403], [$r['resultado'], $r['estado']], 'csrf: un token distinto responde 403 y avisa que hay que cortar');
assert_igual('csrf_invalido', json_decode($r['salida'], true)['codigo'] ?? null, 'csrf: el 403 lleva su codigo');
unset($_SERVER['HTTP_X_CSRF_TOKEN']);
$r = $ejecutar(fn () => Peticion::exigirCsrf());
assert_igual([false, 403], [$r['resultado'], $r['estado']], 'csrf: sin el header también es 403');
unset($_SESSION);
$_SERVER['HTTP_X_CSRF_TOKEN'] = 'cualquiera';
$r = $ejecutar(fn () => Peticion::exigirCsrf());
assert_igual([false, 403], [$r['resultado'], $r['estado']], 'csrf: sin token en la sesión nada pasa');
unset($_SERVER['HTTP_X_CSRF_TOKEN']);

// despachar / exigirMutacion: el manejador del método; GET sin CSRF, el resto con CSRF; sin manejador, 405.
$_SESSION = ['csrf_token' => 'tok'];
$manejadores = ['GET' => fn () => print('leí'), 'POST' => fn () => print('escribí')];
$_SERVER['REQUEST_METHOD'] = 'GET';
$r = $ejecutar(fn () => Peticion::despachar($manejadores));
assert_igual(['leí', 200], [$r['salida'], $r['estado']], 'despachar: GET va a su manejador sin pedir CSRF');
$_SERVER['REQUEST_METHOD'] = 'POST';
$r = $ejecutar(fn () => Peticion::despachar($manejadores));
assert_igual(403, $r['estado'], 'despachar: POST sin token CSRF responde 403 y no ejecuta el manejador');
assert_verdadero(!str_contains($r['salida'], 'escribí'), 'despachar: el manejador de POST no corrió sin CSRF');
$_SERVER['HTTP_X_CSRF_TOKEN'] = 'tok';
$r = $ejecutar(fn () => Peticion::despachar($manejadores));
assert_igual(['escribí', 200], [$r['salida'], $r['estado']], 'despachar: POST con token válido va a su manejador');
$_SERVER['REQUEST_METHOD'] = 'DELETE';
$r = $ejecutar(fn () => Peticion::despachar($manejadores));
assert_igual(405, $r['estado'], 'despachar: un método sin manejador responde 405');
$r = $ejecutar(fn () => Peticion::exigirMutacion('POST'));
assert_igual([false, 405], [$r['resultado'], $r['estado']], 'exigirMutacion: otro método responde 405');
$_SERVER['REQUEST_METHOD'] = 'POST';
$r = $ejecutar(fn () => Peticion::exigirMutacion('POST'));
assert_igual([true, 200], [$r['resultado'], $r['estado']], 'exigirMutacion: método y token correctos pasan');
unset($_SERVER['HTTP_X_CSRF_TOKEN'], $_SERVER['REQUEST_METHOD'], $_SESSION);
http_response_code(200);

// api_texto_de_query / api_entero_de_query: un parámetro que falta o viene como lista vale el valor por defecto.
assert_igual('abc', Consulta::texto(['k' => 'abc'], 'k', 'x'), 'query texto: un texto se devuelve tal cual');
assert_igual('x', Consulta::texto([], 'k', 'x'), 'query texto: si falta vale el defecto');
assert_igual('x', Consulta::texto(['k' => ['a']], 'k', 'x'), 'query texto: una lista (?k[]=a) vale el defecto, no un TypeError');
assert_igual('', Consulta::texto(['k' => ['a']], 'k'), 'query texto: el defecto por omisión es el texto vacío');
assert_igual(25, Consulta::entero(['k' => '25'], 'k', 7), 'query entero: un número escrito se convierte');
foreach (['abc', '', '9223372036854775807', '-9999999999', 'NAN', "\xFF"] as $malo) {
    assert_igual(7, Consulta::entero(['k' => $malo], 'k', 7), 'query entero: ' . var_export($malo, true) . ' vale el defecto, no 0 ni un número que desborde el OFFSET');
}
assert_igual(-3, Consulta::entero(['k' => '-3'], 'k', 7), 'query entero: un negativo se convierte; acotarlo es cosa del endpoint');
assert_igual('x', Consulta::texto(['k' => "\xFF"], 'k', 'x'), 'query texto: bytes que no son UTF-8 valen el defecto (PostgreSQL los rechaza: era un 500)');
assert_igual('ab', Consulta::texto(['k' => "a\0b"], 'k'), 'query texto: sin caracteres NUL');
assert_igual(['n' => 'ab', 'l' => ['cd', 5, null]], Peticion::cuerpoJson('{"n":"a\u0000b","l":["c\u0000d",5,null]}'), 'cuerpo: un NUL se quita, también adentro de una lista (PDO cortaba el texto ahí)');
assert_igual(7, Consulta::entero([], 'k', 7), 'query entero: si falta vale el defecto');
assert_igual(7, Consulta::entero(['k' => ['1']], 'k', 7), 'query entero: una lista vale el defecto, no 1');

// Que ningún endpoint vuelva a armar lo suyo: cada cosa se hace en un solo lugar.
$fuentes = fuentes_php(realpath(__DIR__ . '/../../servidor-php'));
$endpoints = array_filter($fuentes, fn ($ruta) => str_starts_with($ruta, 'codigo/Api/') || str_starts_with($ruta, 'publico/'), ARRAY_FILTER_USE_KEY);
assert_verdadero(count($endpoints) >= 8, 'api: el recorrido encuentra los endpoints (' . count($endpoints) . ')');
assert_igual([], archivos_con_patron($fuentes, '/json_encode\(/', ['responder']), 'api: toda respuesta se serializa con Respuestas::responder(), ningún json_encode suelto');
assert_igual([], archivos_con_patron($fuentes, '#file_get_contents\(\s*[\'"]php://input#', ['cuerpoJson']), 'api: el cuerpo se lee solo con Peticion::cuerpoJson()');
assert_igual([], archivos_con_patron($endpoints, '/Csrf::validarCabecera\(/', ['exigirCsrf']), 'api: el CSRF se exige solo con Peticion::exigirCsrf()');
assert_igual(
    [],
    archivos_con_patron($endpoints, "/'csrf_invalido'|'metodo_no_permitido'/", ['exigirCsrf', 'metodoNoPermitido']),
    'api: el 403 de CSRF y el 405 de método salen de sus helpers, ningún endpoint repite el par código/mensaje'
);
assert_igual([], archivos_con_patron($endpoints, '/\$_GET\[/'), 'api: la query se lee con Consulta::texto() / Consulta::entero(), ningún $_GET[...] suelto');
