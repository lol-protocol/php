<?php

declare(strict_types=1);

// aplicar(): varios cambios a la vez, validando el estado final (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\DependenciaRota;
use LolProtocol\Interruptores\UnknownInterruptor;


@unlink($estado);
$i = $nuevo();
$antes = $i->aplicar(['gen.mascotas:perritos' => false, 'gen.mascotas:gatitos' => false, 'gen.vistas:abanico' => true], 'ana', 'prueba');
comprobar('aplicar devuelve solo lo que cambió, con su valor anterior', $antes === ['gen.mascotas:perritos' => true, 'gen.mascotas:gatitos' => true]);
comprobar('aplicar guarda todo', !$i->activo('gen.mascotas:perritos') && !$i->activo('gen.mascotas:gatitos'));
$h = $i->historial(2);
comprobar('aplicar anota cada cambio con su motivo', count($h) === 2 && $h[0]['motivo'] === 'prueba' && $h[0]['quien'] === 'ana');
$n = count($i->historial(100000));
comprobar('aplicar sin cambios reales devuelve [] y no anota', $i->aplicar(['gen.mascotas:perritos' => false]) === [] && count($i->historial(100000)) === $n);
$i->aplicar(['gen.mascotas:perritos' => true, 'gen.mascotas:gatitos' => true]);

comprobar('aplicar no deja un estado final roto: nada se guarda',
    lanza(fn () => $i->aplicar(['gen.privacidad' => false]), DependenciaRota::class) && $i->activo('gen.privacidad') === true);
comprobar('aplicar valida el estado final, no cada paso: se apaga la cadena entera de una vez',
    count($i->aplicar(array_fill_keys(['gen.privacidad', ...$buscan], false))) === count($buscan) + 1 && !$i->activo('gen.privacidad'));
comprobar('aplicar respeta el mínimo de opciones',
    lanza(fn () => $i->aplicar(['gen.pagos:transferencia' => false, 'gen.pagos:tarjeta' => false, 'gen.pagos:efectivo' => false]), DependenciaRota::class));
comprobar('aplicar con una ref que no existe lanza UnknownInterruptor', lanza(fn () => $i->aplicar(['no.existe' => true]), UnknownInterruptor::class));
$i->aplicar(array_fill_keys(['gen.privacidad', ...$buscan], true));
