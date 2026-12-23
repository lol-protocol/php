<?php

declare(strict_types=1);

use SistemaNuevo\Api\Endpoints\NotasEndpoint;

/** @var PDO $pdo */

// NotasEndpoint::guardar() contra la base real: lo que atender() hace una vez leído el cuerpo (sin sesión ni CSRF).
$admin = 'prueba-notas-endpoint';
$accionId = $pdo->query('SELECT id FROM acciones LIMIT 1')->fetchColumn();
assert_verdadero($accionId !== false, 'notas-endpoint: hay al menos una acción sembrada para probar contra ella');

$responder = function (string $id, string $texto) use ($admin): array {
    http_response_code(200);
    ob_start();
    NotasEndpoint::guardar($id, $texto, $admin);
    return ['estado' => http_response_code(), 'cuerpo' => json_decode((string) ob_get_clean(), true)];
};
$texto = function (PDO $pdo, string $id): ?string {
    $stmt = $pdo->prepare('SELECT texto FROM notas_acciones WHERE accion_id = ?');
    $stmt->execute([$id]);
    $valor = $stmt->fetchColumn();
    return $valor === false ? null : $valor;
};
$decisiones = function (PDO $pdo) use ($admin): array {
    $stmt = $pdo->prepare('SELECT decision FROM registro_notas WHERE administrador = ? ORDER BY id');
    $stmt->execute([$admin]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
};
$limpiar = function () use ($pdo, $accionId, $admin): void {
    $pdo->prepare('DELETE FROM notas_acciones WHERE accion_id = ?')->execute([$accionId]);
    $pdo->prepare('DELETE FROM registro_notas WHERE administrador = ?')->execute([$admin]);
};
$limpiar();

$r = $responder('', 'hola');
assert_igual([400, 'accion_id_requerido'], [$r['estado'], $r['cuerpo']['codigo'] ?? null], 'notas-endpoint: sin accion_id responde 400');
$r = $responder($accionId, str_repeat('a', NotasEndpoint::MAX_CARACTERES + 1));
assert_igual([400, 'nota_demasiado_larga'], [$r['estado'], $r['cuerpo']['codigo'] ?? null], 'notas-endpoint: una nota demasiado larga responde 400');
$r = $responder('no-existe-esta-accion', 'hola');
assert_igual([404, 'accion_no_encontrada'], [$r['estado'], $r['cuerpo']['codigo'] ?? null], 'notas-endpoint: una acción que no existe responde 404');
$r = $responder('no-existe-esta-accion', '   ');
assert_igual(404, $r['estado'], 'notas-endpoint: también con la nota en blanco (que de otro modo sería un DELETE sin error)');
assert_igual([], $decisiones($pdo), 'notas-endpoint: lo rechazado antes del filtro no deja registro');

$r = $responder($accionId, '  Llamó para consultar el estado del pedido.  ');
assert_igual(200, $r['estado'], 'notas-endpoint: una nota normal responde 200');
assert_igual('Llamó para consultar el estado del pedido.', $r['cuerpo']['texto'] ?? null, 'notas-endpoint: responde el texto recortado');
assert_igual(false, $r['cuerpo']['revisar'] ?? null, 'notas-endpoint: una nota normal no queda para revisar');
assert_igual('Llamó para consultar el estado del pedido.', $texto($pdo, $accionId), 'notas-endpoint: la nota queda guardada');

$r = $responder($accionId, 'Es un hijo de puta y lo voy a matar');
assert_igual([422, 'nota_rechazada'], [$r['estado'], $r['cuerpo']['codigo'] ?? null], 'notas-endpoint: un insulto o amenaza responde 422');
assert_verdadero(($r['cuerpo']['motivos'] ?? []) !== [], 'notas-endpoint: el 422 dice los motivos');
assert_igual('Llamó para consultar el estado del pedido.', $texto($pdo, $accionId), 'notas-endpoint: la nota rechazada no pisa la guardada');

$r = $responder($accionId, '   ');
assert_igual([200, ''], [$r['estado'], $r['cuerpo']['texto'] ?? null], 'notas-endpoint: una nota en blanco responde 200 con texto vacío');
assert_igual(null, $texto($pdo, $accionId), 'notas-endpoint: una nota en blanco borra la guardada');
assert_igual(['aprobada', 'rechazada', 'borrada'], $decisiones($pdo), 'notas-endpoint: el registro anota aprobada, rechazada y borrada, en ese orden');

$limpiar();
