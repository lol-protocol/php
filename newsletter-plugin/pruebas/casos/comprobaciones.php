<?php

declare(strict_types=1);

// Casos de las cinco comprobaciones, cada una con documentos de ejemplo a los que se les rompe una cosa.

use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\AbiertasCoherentes;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\NumeracionSecuencial;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\ReferenciasCruzadas;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\TablasDelModelo;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\TerminosObsoletos;
use LolProtocol\NewsletterPlugin\Docs\Comprobador;

// Los de ejemplo pasan todo.
foreach (Comprobador::correr(base()) as $nombre => $r) {
    prueba("base coherente: $nombre " . implode('; ', $r->detalle), $r->esOk());
}

// Numeración, referencias y archivos citados: se edita docs/05, que es donde viven las decisiones.
const D05 = 'docs/05-riesgos-y-pendientes.md';
prueba('numeración con hueco', falla(new NumeracionSecuencial(), editado(D05, "2. **Dos.**\n\n## Decisiones pendientes", "3. **Dos.**\n\n## Decisiones pendientes"), 'decisiones tomadas'));
prueba('cita a decisión inexistente', falla(new ReferenciasCruzadas(), editado(D05, '2. **Dos.**', '2. **Dos.** ver decisión 9.'), 'decisión 9'));
prueba('cita a fila inexistente', falla(new ReferenciasCruzadas(), editado(D05, 'fila 1', 'fila 8'), 'fila 8'));
prueba('cita a archivo inexistente', falla(new ReferenciasCruzadas(), editado(D05, '2. **Dos.**', '2. **Dos.** ver docs/99-nada.md.'), 'docs/99-nada.md'));
prueba('plural citado que no existe', falla(new ReferenciasCruzadas(), editado(D05, '2. **Dos.**', '2. **Dos.** Ver pendientes 1 y 7.'), 'pendiente 7'));

// Tablas
prueba('tabla sin plazo', falla(new TablasDelModelo(), base(['docs/02-diseno-funcional.md' => "## 3. Modelo\n\n- `send_log(id)`\n- `nueva(id)`\n"]), '`nueva`'));
prueba('tabla sin registro', falla(new TablasDelModelo(), base(['docs/06-ley-21719.md' => "## 1. Registro\n\n| a | b |\n|---|---|\n| x | y |\n\n## 3. P\n\n1. **u**\n"]), 'registro'));

// Obsoletos
prueba('término obsoleto', falla(new TerminosObsoletos(), base(['docs/01-politicas.md' => "usa `sensitive_event_familiar` aquí\n"]), 'sensitive_event_familiar'));
prueba('término obsoleto permitido al contar el reemplazo', (new TerminosObsoletos())->ejecutar(base(['docs/01-politicas.md' => "`sensitive_event_familiar` se reemplaza por otra\n"]))->esOk());

prueba('término obsoleto: sistema existente', falla(new TerminosObsoletos(), base(['docs/01-politicas.md' => "se apoya en el sistema existente\n"]), 'sistema existente'));

// Abiertas
prueba('abierta sin citar', falla(new AbiertasCoherentes(), base(['docs/00-inconsistencias.md' => "| 1 | a | Propuesta |\n| 2 | b | Propuesta |\n\n- Quedan abiertas: la 2.\n"]), 'fila 1'));
prueba('cerrada citada', falla(new AbiertasCoherentes(), base(['docs/00-inconsistencias.md' => "| 1 | a | Resuelta |\n\n- Quedan abiertas: la 1.\n"]), 'ya no está abierta'));
