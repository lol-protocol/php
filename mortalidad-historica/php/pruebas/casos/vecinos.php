<?php

declare(strict_types=1);

use MortalidadHistorica\Vecinos;

// Vecinos::exceso, solo: la mediana con un número par o impar de vecinos, y sin dato con menos de cuatro.
casiIgual(3.0, Vecinos::exceso(300, [100, 100, 100, 100]), 'exceso: cuatro vecinos iguales');
casiIgual(3.0, Vecinos::exceso(30, [10, 50, 10, 20, 10]), 'exceso: cinco vecinos, mediana 10');
casiIgual(1.2, Vecinos::exceso(30, [10, 40, 20, 30]), 'exceso: cuatro vecinos, mediana 25');
igual(null, Vecinos::exceso(300, [100, 100, 100]), 'exceso: tres vecinos, sin dato');

// Vecinos::excesoEnVentana: las claves de ±ventana que existan, sin la propia; sin dato si falta la clave o hay pocos vecinos.
$serie = [1 => 10, 2 => 10, 3 => 30, 4 => 10, 5 => 10, 9 => 99];
$valorDe = fn (int $k): ?int => $serie[$k] ?? null;
casiIgual(3.0, Vecinos::excesoEnVentana($valorDe, 3, 2), 'excesoEnVentana: cuatro vecinos, mediana 10');
igual(null, Vecinos::excesoEnVentana($valorDe, 3, 1), 'excesoEnVentana: solo dos vecinos');
igual(null, Vecinos::excesoEnVentana($valorDe, 7, 5), 'excesoEnVentana: la clave no está');
igual(null, Vecinos::excesoEnVentana($valorDe, 1, 3), 'excesoEnVentana: en el extremo faltan vecinos');
