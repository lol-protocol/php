<?php

declare(strict_types=1);

// FUNCIONES.md (la carga pruebas/ejecutar.php: comparte sus variables y funciones).


exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($raiz . '/bin/generar.php') . ' --comprobar 2>&1', $salida, $codigo);
comprobar('FUNCIONES.md está al día con catalogo.json', $codigo === 0, implode(' ', $salida));
