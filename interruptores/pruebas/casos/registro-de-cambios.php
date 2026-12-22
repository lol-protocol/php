<?php

declare(strict_types=1);

// Registro de cambios (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\UnknownInterruptor;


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
