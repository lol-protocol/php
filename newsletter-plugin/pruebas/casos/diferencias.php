<?php

declare(strict_types=1);

// Casos de Diferencias, Resultado e Informe.

use LolProtocol\NewsletterPlugin\Docs\Diferencias;
use LolProtocol\NewsletterPlugin\Docs\Informe;
use LolProtocol\NewsletterPlugin\Docs\Referencias;
use LolProtocol\NewsletterPlugin\Docs\Resultado;

igual('faltantes', ['falta 1', 'falta 3'], Diferencias::faltantes([1, 2, 3], [2], 'falta %s'));
igual('faltantes sin diferencia', [], Diferencias::faltantes(['a'], ['a'], 'x %s'));
igual('entre, los dos sentidos', ['solo A: 1', 'solo B: 3'], Diferencias::entre([1, 2], [2, 3], 'solo A: %s', 'solo B: %s'));

igual('resultado ok', true, Resultado::segun('c', [])->esOk());
igual('resultado con problemas', ['mal'], Resultado::segun('c', ['mal'])->detalle);

$mixto = ['uno' => Resultado::ok(), 'dos' => Resultado::error('x', ['mal aquí'])];
igual('informe: cuenta los fallos', [1, 0], [Informe::fallos($mixto), Informe::fallos(['a' => Resultado::ok()])]);
prueba('informe: texto con error', str_contains(Informe::texto($mixto), "ERROR  dos\n         mal aquí\n") && str_contains(Informe::texto($mixto), '1 comprobación(es) con problemas'));
prueba('informe: todo bien', str_contains(Informe::texto(['a' => Resultado::ok()]), 'Todo en orden.'));

// Referencias
$docs = base();
$cita = static fn (string $texto): array => Referencias::inexistentes($docs, 'docs/x.md', $texto, '/fila (\\d+)/', 1, static fn (string $n): bool => $n === '1', 'no hay fila %s');
igual('referencias: una que no existe', ['docs/x.md:2: no hay fila 9'], $cita("fila 1\nfila 9"));
igual('referencias: todas existen', [], $cita('fila 1'));
