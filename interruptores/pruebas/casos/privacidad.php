<?php

declare(strict_types=1);

// Privacidad: lo que busca, deduce, infiere o estima depende de ella; y las políticas al apagar (la carga pruebas/ejecutar.php: comparte sus variables y funciones).

use LolProtocol\Interruptores\DependenciaRota;


$i = $nuevo();
$buscan = ['gen.fuentes-externas', 'gen.directorios', 'gen.busqueda', 'gen.prensa', 'gen.congresos', 'gen.deduccion', 'gen.inferencia', 'gen.estimacion', 'gen.busqueda-fuentes', 'gen.busqueda-paises', 'gen.exclusiones'];
$dependientes = $i->dependientesActivos('gen.privacidad');
sort($buscan);
sort($dependientes);
comprobar('todo lo que busca, deduce, infiere o estima depende de gen.privacidad', $dependientes === $buscan, implode(',', $dependientes));
comprobar('no se apaga la protección de personas vivas mientras algo las busca',
    lanza(fn () => $i->cambiar('gen.privacidad', false), DependenciaRota::class));
apagarEnCascada($i, 'gen.privacidad');
comprobar('en cascada se apaga todo lo que las busca y luego la protección', !$i->activo('gen.privacidad') && !$i->activo('gen.prensa'));
comprobar('sin la protección, no se enciende una búsqueda',
    lanza(fn () => $i->cambiar('gen.prensa', true), DependenciaRota::class));

$conNoDisponible = ['gen.pagos', 'gen.pasarela', 'pos.pasarela', 'gen.retiros', 'gen.exportar'];
foreach ($conNoDisponible as $id) {
    comprobar("«{$id}» se muestra como no disponible al apagarse", $i->alApagar($id) === 'no_disponible');
}
comprobar('una opción de la pasarela hereda «no_disponible»', $i->alApagar('gen.pasarela:stripe') === 'no_disponible');
comprobar('perritos y gatitos son dos interruptores independientes', array_column($i->catalogo()['gen.mascotas']['opciones'], 'id') === ['perritos', 'gatitos']);
comprobar('ya no queda ninguna función supuesta: la persona confirmó las de búsqueda',
    array_filter($i->catalogo(), fn ($f) => $f['supuesto']) === []);
