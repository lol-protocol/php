<?php

declare(strict_types=1);

// Casos de las cinco comprobaciones, cada una con documentos de ejemplo a los que se les rompe una cosa.

use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\AbiertasCoherentes;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\NumeracionSecuencial;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\ReferenciasCruzadas;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\TablasDelModelo;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\TerminosObsoletos;
use LolProtocol\NewsletterPlugin\Docs\Comprobador;
use LolProtocol\NewsletterPlugin\Docs\Rutas;

// Los de ejemplo pasan todo.
foreach (Comprobador::correr(base()) as $nombre => $r) {
    prueba("base coherente: $nombre " . implode('; ', $r->detalle), $r->esOk());
}

// Numeración, referencias y archivos citados: se edita docs/05, que es donde viven las decisiones.
prueba('numeración con hueco', falla(new NumeracionSecuencial(), editado(Rutas::D05, "2. **Dos.**\n\n## Decisiones pendientes", "3. **Dos.**\n\n## Decisiones pendientes"), 'decisiones tomadas'));
prueba('cita a decisión inexistente', falla(new ReferenciasCruzadas(), editado(Rutas::D05, '2. **Dos.**', '2. **Dos.** ver decisión 9.'), 'decisión 9'));
prueba('cita a fila inexistente', falla(new ReferenciasCruzadas(), editado(Rutas::D05, 'fila 1', 'fila 8'), 'fila 8'));
prueba('cita a archivo inexistente', falla(new ReferenciasCruzadas(), editado(Rutas::D05, '2. **Dos.**', '2. **Dos.** ver docs/99-nada.md.'), 'docs/99-nada.md'));
prueba('plural citado que no existe', falla(new ReferenciasCruzadas(), editado(Rutas::D05, '2. **Dos.**', '2. **Dos.** Ver pendientes 1 y 7.'), 'pendiente 7'));
prueba('fila repetida', falla(new NumeracionSecuencial(), editado(Rutas::D00, '| 2 | b |', "| 1 | z | Resuelta |\n| 2 | b |"), 'filas'));
foreach (['repetida' => '1, 3, 3', 'desordenada' => '3, 1'] as $caso => $numeros) {
    $tabla = '| ' . str_replace(', ', " | a |\n| ", $numeros) . " | a |\n";
    prueba("fila $caso en docs/06", falla(new NumeracionSecuencial(), editado(Rutas::D06, '## 3. Puntos', "$tabla\n## 3. Puntos"), "docs/06, filas: hay números repetidos o desordenados ($numeros)"));
}
prueba('docs/06 puede saltarse filas', (new NumeracionSecuencial())->ejecutar(editado(Rutas::D06, '## 3. Puntos', "| 1 | a |\n| 5 | b |\n\n## 3. Puntos"))->esOk());
prueba('fila propia que no existe', falla(new ReferenciasCruzadas(), editado(Rutas::D00, 'Reemplazada por la 2', 'Reemplazada por la fila 9'), 'fila 9'));
prueba('fila de docs/06 que no existe', falla(new ReferenciasCruzadas(), base([Rutas::D01 => "docs/06, filas 1 y 9\n", Rutas::D06 => "| 1 | a |\n| 3 | b |\n"]), 'fila 9'));
prueba('fila de docs/06 saltada en la tabla', !falla(new ReferenciasCruzadas(), base([Rutas::D01 => "docs/06, fila 2\n", Rutas::D06 => "| 1 | a |\n| 3 | b |\n"]), 'fila 2'));

// Tablas
prueba('tabla sin plazo', falla(new TablasDelModelo(), base([Rutas::D02 => "## 3. Modelo\n\n- `send_log(id)`\n- `nueva(id)`\n"]), '`nueva`'));
prueba('tabla sin registro', falla(new TablasDelModelo(), base([Rutas::D06 => "## 1. Registro\n\n| a | b |\n|---|---|\n| x | y |\n\n## 3. P\n\n1. **u**\n"]), 'registro'));
prueba('registro con una tabla que no está en el modelo', falla(new TablasDelModelo(), editado(Rutas::D06, '`send_log`', '`send_log` y `otra_tabla`'), '`otra_tabla`'));

// Obsoletos
prueba('término obsoleto', falla(new TerminosObsoletos(), base([Rutas::D01 => "usa `sensitive_event_familiar` aquí\n"]), 'sensitive_event_familiar'));
prueba('término obsoleto permitido al contar el reemplazo', (new TerminosObsoletos())->ejecutar(base([Rutas::D01 => "`sensitive_event_familiar` se reemplaza por otra\n"]))->esOk());

prueba('término obsoleto: sistema existente', falla(new TerminosObsoletos(), base([Rutas::D01 => "se apoya en el sistema existente\n"]), 'sistema existente'));

// Abiertas
prueba('abierta sin citar', falla(new AbiertasCoherentes(), base([Rutas::D00 => "| 1 | a | Propuesta |\n| 2 | b | Propuesta |\n\n- Quedan abiertas: la 2.\n"]), 'fila 1'));
prueba('cerrada citada', falla(new AbiertasCoherentes(), base([Rutas::D00 => "| 1 | a | Resuelta |\n\n- Quedan abiertas: la 1.\n"]), 'ya no está abierta'));
