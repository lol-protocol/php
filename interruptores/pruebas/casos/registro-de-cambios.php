<?php

declare(strict_types=1);

// Registro de cambios (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\Tiempo;
use LolProtocol\Interruptores\UnknownInterruptor;
use LolProtocol\Interruptores\Usuarios;


// La prueba del estado dañado dejó un estado.json roto a propósito: se quita antes de seguir.
@unlink($estado);
$i = $nuevo();
$i->cambiar('gen.estilo-iconos:gris', false, 'ana');
$i->cambiar('gen.estilo-iconos:gris', true, 'luis');
$h = $i->historial(2);
comprobar('el historial trae el cambio más nuevo primero', $h[0]['quien'] === 'luis' && $h[0]['despues'] === true);
comprobar('cada entrada guarda quién, qué y el antes y el después',
    $h[1]['quien'] === 'ana' && $h[1]['ref'] === 'gen.estilo-iconos:gris' && $h[1]['antes'] === true && $h[1]['despues'] === false);
comprobar('historial(n) respeta el límite', count($i->historial(1)) === 1);

$i->cambiar('gen.estilo-iconos:gris', false, "ana\n\t");
comprobar('el nombre de quien cambia pierde los caracteres de control', $i->historial(1)[0]['quien'] === 'ana');

$antes = count($i->historial(100000));
comprobar('un cambio rechazado no se anota', lanza(fn () => $i->cambiar('no.existe', true, 'ana'), UnknownInterruptor::class)
    && count($i->historial(100000)) === $antes);

$antes = count($i->historial(100000));
$i->cambiar('gen.estilo-iconos:gris', false, 'ana'); // ya está apagada
comprobar('un cambio al mismo valor no se guarda ni se anota (igual que aplicar())', count($i->historial(100000)) === $antes);
comprobar('un cambio real sí se anota', ($i->cambiar('gen.estilo-iconos:gris', true, 'ana') ?? true) && count($i->historial(100000)) === $antes + 1);

comprobar('Tiempo::iso da UTC con Z y Tiempo::corto no lleva segundos',
    Tiempo::iso(86400 * 365) === '1971-01-01T00:00:00Z' && Tiempo::corto(86400 * 365) === '1971-01-01 00:00'
    && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', Tiempo::iso()) === 1);
comprobar('NOMBRE_VALIDO admite lo que admite crear() y rechaza lo demás',
    preg_match(Usuarios::NOMBRE_VALIDO, 'ana.perez-1') === 1 && preg_match(Usuarios::NOMBRE_VALIDO, 'Ana') === 0
    && preg_match(Usuarios::NOMBRE_VALIDO, "ana\n") === 0 && preg_match(Usuarios::NOMBRE_VALIDO, 'ab') === 0);
