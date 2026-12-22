<?php

declare(strict_types=1);

// Persistencia (la carga pruebas/ejecutar.php: comparte sus variables y funciones).


$i = $nuevo();
$i->cambiar('gen.estilo-iconos:gris', false);
$otro = $nuevo();
comprobar('el estado se guarda y otra instancia lo lee', $otro->activo('gen.estilo-iconos:gris') === false);
comprobar('el archivo de estado es JSON con booleanos',
    json_decode((string) file_get_contents($estado), true)['gen.estilo-iconos:gris'] === false);

// Refs que ya no existen se ignoran al leer.
file_put_contents($estado, json_encode(['fantasma' => false, 'gen.vistas:fantasma' => false, 'gen.estilo-iconos:gris' => true]));
$otro = $nuevo();
comprobar('refs que no están en el catálogo se ignoran', !array_key_exists('fantasma', $otro->interruptores()));
comprobar('el valor guardado gana sobre el de por defecto', $otro->activo('gen.estilo-iconos:gris') === true);

file_put_contents($estado, '{no es json');
comprobar('un estado dañado lanza error y no se pisa en silencio',
    lanza(fn () => $nuevo()->activo('gen.vistas'), \RuntimeException::class));
