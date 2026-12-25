<?php

declare(strict_types=1);

// Dependencias de una opción: la tarjeta depende de Stripe (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

$i = $nuevo();
comprobar('no se apaga Stripe mientras la tarjeta lo necesita', seNiega($i, 'gen.pasarela:stripe', false));
comprobar('dependientesActivos de Stripe incluye la opción tarjeta', in_array('gen.pagos:tarjeta', $i->dependientesActivos('gen.pasarela:stripe'), true));
comprobar('apagar la función pasarela también la protege la tarjeta', seNiega($i, 'gen.pasarela', false));
apagarEnCascada($i, 'gen.pasarela');
comprobar('en cascada se apaga la tarjeta y luego la pasarela', !$i->activo('gen.pagos:tarjeta') && !$i->activo('gen.pasarela'));
comprobar('las otras formas de pago siguen: transferencia no depende de Stripe', $i->activo('gen.pagos:transferencia') === true);
comprobar('sin Stripe no se enciende la tarjeta', seNiega($i, 'gen.pagos:tarjeta', true));
comprobar('faltanParaEncender de la tarjeta señala la opción de Stripe', in_array('gen.pasarela:stripe', $i->faltanParaEncender('gen.pagos:tarjeta'), true));
$i->cambiar('gen.pasarela', true);
$i->cambiar('gen.pagos:tarjeta', true);
comprobar('con Stripe encendido, la tarjeta vuelve', $i->activo('gen.pagos:tarjeta') === true);
