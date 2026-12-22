<?php

declare(strict_types=1);

// Política al apagar (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\Interruptores;


comprobar('una función sin política usa «ocultar»', $i->alApagar('gen.vistas') === 'ocultar');
comprobar('una opción usa la política de su función', $i->alApagar('gen.vistas:abanico') === 'ocultar');
file_put_contents($malo, json_encode(array_merge($base, ['funciones' => [$fn('a', ['al_apagar' => 'mal'])]])));
comprobar('una política al apagar desconocida impide cargar el catálogo',
    lanza(fn () => new Interruptores($malo, $estado), \RuntimeException::class));
