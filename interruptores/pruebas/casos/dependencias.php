<?php

declare(strict_types=1);

// Dependencias (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\DependenciaRota;


$i = $nuevo();
comprobar('no se apaga el filtro de textos (opción) mientras retiros lo necesita',
    lanza(fn () => $i->cambiar('gen.filtro:textos', false), DependenciaRota::class));
comprobar('no se apaga la función gen.filtro entera mientras retiros la necesita',
    lanza(fn () => $i->cambiar('gen.filtro', false), DependenciaRota::class));
comprobar('dependientesActivos de la opción incluye gen.retiros',
    in_array('gen.retiros', $i->dependientesActivos('gen.filtro:textos'), true));

apagarEnCascada($i, 'gen.filtro:textos');
comprobar('en cascada se apaga el filtro de textos y sus dependientes',
    $i->activo('gen.retiros') === false && $i->activo('gen.bak-notas') === false
    && $i->activo('pos.mb-v-editor') === false && $i->activo('pos.mb-h-propios') === false);
comprobar('no se enciende gen.retiros con su filtro apagado',
    lanza(fn () => $i->cambiar('gen.retiros', true), DependenciaRota::class));
comprobar('faltanParaEncender señala la opción del filtro',
    in_array('gen.filtro:textos', $i->faltanParaEncender('gen.retiros'), true));

// Restaurar: encender en orden de dependencias.
$i->cambiar('gen.filtro:textos', true);
$i->cambiar('gen.retiros', true);
$i->cambiar('gen.backoffice', true);
$i->cambiar('gen.bak-notas', true);
$i->cambiar('pos.mb-h-propios', true);
$i->cambiar('pos.mb-h-app', true);
$i->cambiar('pos.mb-v-editor', true);
comprobar('restaurar en orden deja todo encendido', $i->activo('gen.bak-notas') && $i->activo('pos.mb-h-app') && $i->activo('gen.retiros'));

// Cadena de Marcalibros: la app necesita el módulo propio.
comprobar('no se apaga el módulo propio mientras la app lo necesita',
    lanza(fn () => $i->cambiar('pos.mb-h-propios', false), DependenciaRota::class));
apagarEnCascada($i, 'pos.mb-h-propios');
comprobar('en cascada se apagan la app y luego el módulo',
    $i->activo('pos.mb-h-app') === false && $i->activo('pos.mb-h-propios') === false);
$i->cambiar('pos.mb-h-propios', true);
$i->cambiar('pos.mb-h-app', true);

// Notas del backoffice: depende de la función y de una opción de otra.
comprobar('no se apaga gen.backoffice mientras las notas lo necesitan',
    lanza(fn () => $i->cambiar('gen.backoffice', false), DependenciaRota::class));
