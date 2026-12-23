<?php

declare(strict_types=1);

// Escenas (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\Escenas;
use LolProtocol\Interruptores\UnknownInterruptor;


@unlink($estado);
$ultima = $tmp . '/ultima-escena.json';
@unlink($ultima);
$i = $nuevo();
$esc = new Escenas($raiz . '/escenas.json', $i, $ultima);
comprobar('hay escenas, y cada una nombra solo refs y tipos que existen (si no, el constructor falla)', count($esc->escenas()) >= 4);

$antesEstado = $i->interruptores();
$cambiados = $esc->aplicar('mantenimiento', 'ana');
comprobar('mantenimiento apaga los pagos y las búsquedas externas', !$i->activo('gen.pagos') && !$i->activo('gen.prensa') && count($cambiados) > 5);
comprobar('mantenimiento deja un estado válido', $i->activo('gen.privacidad') === true);
$esc->deshacer('ana');
comprobar('deshacer restaura exactamente el estado de antes', $i->interruptores() === $antesEstado);
comprobar('deshacer sin nada que deshacer lanza error', lanza(fn () => $esc->deshacer('ana'), \RuntimeException::class));

$esc->aplicar('emergencia', 'ana');
comprobar('emergencia apaga lo de producto, interno, datos y visual', !$i->activo('gen.vistas') && !$i->activo('gen.backoffice') && !$i->activo('gen.pagos') && !$i->activo('pos.portadas'));
comprobar('emergencia mantiene la protección, el filtro y los retiros',
    $i->activo('gen.privacidad') && $i->activo('gen.filtro') && $i->activo('gen.retiros') && $i->activo('gen.filtro:textos'));
comprobar('emergencia pide confirmación', $esc->escenas()['emergencia']['confirmar'] === true);
$esc->deshacer('ana');
comprobar('deshacer la emergencia restaura todo', $i->interruptores() === $antesEstado);

$esc->aplicar('silencio', 'ana');
comprobar('silencio apaga los asistentes y el marketing', !$i->activo('gen.mascotas:perritos') && !$i->activo('gen.marketing'));
$esc->aplicar('campana', 'ana');
comprobar('campaña enciende lo que silencio apagó', $i->activo('gen.mascotas:perritos') && $i->activo('gen.marketing:correo'));
comprobar('una escena inexistente lanza UnknownInterruptor', lanza(fn () => $esc->aplicar('nada', 'ana'), UnknownInterruptor::class));
$esc->deshacer('ana'); // solo se recuerda la última escena: deshace la campaña
comprobar('solo se deshace la última escena', $esc->ultima() === null);

// un archivo de «última escena» dañado o con otra forma no se deshace a medias: es como si no hubiera
foreach (['antes no es un mapa' => '{"escena":"mantenimiento","antes":"x"}', 'un valor que no es booleano' => '{"escena":"mantenimiento","antes":{"gen.pagos":"si"}}', 'sin escena' => '{"antes":{"gen.pagos":true}}', 'no es JSON' => '{'] as $caso => $contenido) {
    file_put_contents($ultima, $contenido);
    comprobar("una última escena dañada ({$caso}) se ignora", $esc->ultima() === null);
}
file_put_contents($ultima, '{"escena":"mantenimiento","antes":{"gen.pagos":true}}');
comprobar('un archivo de una versión anterior (sin quien, ts ni despues) se sigue leyendo', ($esc->ultima()['antes'] ?? null) === ['gen.pagos' => true]);
@unlink($ultima);

// deshacer respeta lo que alguien cambió después de la escena
$esc->aplicar('mantenimiento', 'ana');
$i->cambiar('gen.pagos', true, 'bea'); // alguien vuelve a encender los pagos a mano
$r = $esc->deshacer('ana');
comprobar('deshacer no toca lo que alguien cambió después, y lo cuenta', in_array('gen.pagos', $r['saltados'], true) && $i->activo('gen.pagos') && $r['restaurados'] !== []);
comprobar('deshacer restaura lo demás', $i->activo('gen.prensa') === ($antesEstado['gen.prensa'] ?? true));
$esc->aplicar('mantenimiento', 'ana');
$r = $esc->deshacer('ana');
comprobar('sin cambios posteriores no se salta nada', $r['saltados'] === []);

$roto = $tmp . '/escenas-rotas.json';
file_put_contents($roto, json_encode(['escenas' => [['id' => 'mala', 'apagar' => ['no.existe']]]]));
comprobar('una escena que nombra una ref inexistente impide cargar', lanza(fn () => new Escenas($roto, $i, $ultima), \RuntimeException::class));
file_put_contents($roto, json_encode(['escenas' => [['id' => 'mala', 'apagar_tipos' => ['inventado']]]]));
comprobar('una escena con un tipo inexistente impide cargar', lanza(fn () => new Escenas($roto, $i, $ultima), \RuntimeException::class));
