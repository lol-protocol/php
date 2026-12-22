<?php

declare(strict_types=1);

// Dependencias de una opción: la tarjeta depende de Stripe (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\DependenciaRota;


$i = $nuevo();
comprobar('no se apaga Stripe mientras la tarjeta lo necesita',
    lanza(fn () => $i->cambiar('gen.pasarela:stripe', false), DependenciaRota::class));
comprobar('dependientesActivos de Stripe incluye la opción tarjeta', in_array('gen.pagos:tarjeta', $i->dependientesActivos('gen.pasarela:stripe'), true));
comprobar('apagar la función pasarela también la protege la tarjeta',
    lanza(fn () => $i->cambiar('gen.pasarela', false), DependenciaRota::class));
apagarEnCascada($i, 'gen.pasarela');
comprobar('en cascada se apaga la tarjeta y luego la pasarela', !$i->activo('gen.pagos:tarjeta') && !$i->activo('gen.pasarela'));
comprobar('las otras formas de pago siguen: transferencia no depende de Stripe', $i->activo('gen.pagos:transferencia') === true);
comprobar('sin Stripe no se enciende la tarjeta', lanza(fn () => $i->cambiar('gen.pagos:tarjeta', true), DependenciaRota::class));
comprobar('faltanParaEncender de la tarjeta señala la opción de Stripe', in_array('gen.pasarela:stripe', $i->faltanParaEncender('gen.pagos:tarjeta'), true));
$i->cambiar('gen.pasarela', true);
$i->cambiar('gen.pagos:tarjeta', true);
comprobar('con Stripe encendido, la tarjeta vuelve', $i->activo('gen.pagos:tarjeta') === true);
