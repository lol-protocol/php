<?php

declare(strict_types=1);

// Opciones (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\DependenciaRota;


$i = $nuevo();
$i->cambiar('gen.mascotas', false);
comprobar('una opción no se ve si su función está apagada', $i->activo('gen.mascotas:perritos') === false);
comprobar('pero conserva su propio interruptor encendido', $i->interruptores()['gen.mascotas:perritos'] === true);
$i->cambiar('gen.mascotas', true);
$i->cambiar('gen.mascotas:gatitos', false);
comprobar('apagar gatitos no apaga perritos', $i->activo('gen.mascotas:perritos') === true && $i->activo('gen.mascotas:gatitos') === false);

// Mínimo de opciones: medios de pago necesita al menos 1 encendido mientras la función esté encendida.
$i = $nuevo();
$i->cambiar('gen.pagos:transferencia', false);
$i->cambiar('gen.pagos:tarjeta', false);
comprobar('se puede dejar una sola forma de pago', $i->activo('gen.pagos:efectivo') === true);
comprobar('no se puede apagar la última forma de pago',
    lanza(fn () => $i->cambiar('gen.pagos:efectivo', false), DependenciaRota::class));
$i->cambiar('gen.pagos', false);
comprobar('con la función apagada, el mínimo deja de aplicar',
    lanza(fn () => $i->cambiar('gen.pagos:efectivo', false), DependenciaRota::class) === false);
$i->cambiar('gen.pagos:efectivo', false);
comprobar('no se puede encender la función sin ninguna opción encendida',
    lanza(fn () => $i->cambiar('gen.pagos', true), DependenciaRota::class));
$i->cambiar('gen.pagos:tarjeta', true);
$i->cambiar('gen.pagos', true);
comprobar('con una opción encendida, la función vuelve a encenderse', $i->activo('gen.pagos') === true);
$i->cambiar('gen.pagos:transferencia', true);
$i->cambiar('gen.pagos:efectivo', true);
$i->cambiar('gen.pagos:tarjeta', true);
