<?php

declare(strict_types=1);

use MortalidadHistorica\Vecinos;

// Vecinos::exceso, solo: la mediana con un número par o impar de vecinos, y sin dato con menos de cuatro.
casiIgual(3.0, Vecinos::exceso(300, [100, 100, 100, 100]), 'exceso: cuatro vecinos iguales');
casiIgual(3.0, Vecinos::exceso(30, [10, 50, 10, 20, 10]), 'exceso: cinco vecinos, mediana 10');
casiIgual(1.2, Vecinos::exceso(30, [10, 40, 20, 30]), 'exceso: cuatro vecinos, mediana 25');
igual(null, Vecinos::exceso(300, [100, 100, 100]), 'exceso: tres vecinos, sin dato');
