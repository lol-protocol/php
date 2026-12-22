<?php

declare(strict_types=1);

// Catálogo roto (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\Interruptores;


$malo = $tmp . '/malo.json';
$base = ['plataformas' => ['genealogia' => 'A']];
$fn = function (string $id, array $extra = []): array {
    return array_merge([
        'id' => $id, 'plataforma' => 'genealogia', 'nombre' => $id, 'tipo' => 'producto',
        'origen' => 'repo', 'carpetas' => [], 'descripcion' => '', 'depende_de' => [],
        'por_defecto' => true, 'opciones' => [],
    ], $extra);
};
$cargar = fn (array $funciones): bool => lanza(function () use ($malo, $estado, $base, $funciones) {
    file_put_contents($malo, json_encode(array_merge($base, ['funciones' => $funciones])));
    new Interruptores($malo, $estado);
}, \RuntimeException::class);

comprobar('un id de función repetido impide cargar', $cargar([$fn('a'), $fn('a')]));
comprobar('un id de función con «:» impide cargar', $cargar([$fn('a:b')]));
comprobar('una opción repetida impide cargar', $cargar([$fn('a', ['opciones' => [['id' => 'x'], ['id' => 'x']]])]));
comprobar('un mínimo mayor que el número de opciones impide cargar', $cargar([$fn('a', ['min_opciones' => 2, 'opciones' => [['id' => 'x']]])]));
comprobar('una dependencia a una función inexistente impide cargar', $cargar([$fn('a', ['depende_de' => ['b']])]));
comprobar('una dependencia a una opción inexistente impide cargar', $cargar([$fn('a', ['opciones' => [['id' => 'x']]]), $fn('b', ['depende_de' => ['a:y']])]));
comprobar('una dependencia a sí misma impide cargar', $cargar([$fn('a', ['depende_de' => ['a']])]));
comprobar('una dependencia de opción a algo que no existe impide cargar', $cargar([$fn('a', ['opciones' => [['id' => 'x', 'depende_de' => ['zz']]]])]));
comprobar('una opción que depende de sí misma impide cargar', $cargar([$fn('a', ['opciones' => [['id' => 'x', 'depende_de' => ['a:x']]]])]));
comprobar('una plataforma inexistente impide cargar', $cargar([$fn('a', ['plataforma' => 'nope'])]));
comprobar('un catálogo bueno sí carga', !$cargar([$fn('a', ['opciones' => [['id' => 'x']], 'min_opciones' => 1]), $fn('b', ['depende_de' => ['a:x']])]));
