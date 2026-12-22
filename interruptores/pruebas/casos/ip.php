<?php

declare(strict_types=1);

// Ip: lo que se guarda en el registro (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\Ip;


comprobar('IPv4 pierde el último octeto', Ip::enmascarar('203.0.113.87') === '203.0.113.0');
comprobar('IPv6 se queda con el prefijo /64', Ip::enmascarar('2001:db8:1:2:3:4:5:6') === '2001:db8:1:2::');
comprobar('lo que no es una IP se guarda como «desconocida»', Ip::enmascarar('no es ip') === 'desconocida');
