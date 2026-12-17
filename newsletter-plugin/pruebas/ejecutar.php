<?php

declare(strict_types=1);

// Pruebas del comprobador de documentos. Uso: php pruebas/ejecutar.php (sin dependencias).

require __DIR__ . '/../src/cargar.php';

use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\AbiertasCoherentes;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\NumeracionSecuencial;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\ReferenciasCruzadas;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\TablasDelModelo;
use LolProtocol\NewsletterPlugin\Docs\Comprobaciones\TerminosObsoletos;
use LolProtocol\NewsletterPlugin\Docs\Comprobador;
use LolProtocol\NewsletterPlugin\Docs\Diferencias;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Indice;
use LolProtocol\NewsletterPlugin\Docs\Markdown;

$total = 0;
$fallos = 0;
function prueba(string $nombre, bool $condicion): void
{
    global $total, $fallos;
    $total++;
    if (!$condicion) {
        $fallos++;
        echo "FALLA: $nombre\n";
    }
}

/** Documentos mínimos y coherentes; cada prueba rompe una cosa. */
function base(array $cambios = []): Documentos
{
    $textos = [
        'docs/00-inconsistencias.md' => "# 00\n\n| # | Qué | Estado |\n|---|---|---|\n| 1 | a | Resuelta |\n| 2 | b | Propuesta |\n| 3 | c | Reemplazada por la 2 |\n\n- Quedan abiertas: la 2.\n",
        'docs/01-politicas.md' => "# 01\n\n## 10. Plazos\n\n| Dato | Plazo |\n|---|---|\n| `send_log` | 1 año |\n",
        'docs/02-diseno-funcional.md' => "# 02\n\n## 3. Modelo\n\n- `send_log(id, user_id)`\n\n## 4. Otro\n",
        'docs/05-riesgos-y-pendientes.md' => "# 05\n\n## Decisiones tomadas\n\n1. **Una.** Ver docs/00-inconsistencias.md, fila 1.\n2. **Dos.**\n\n## Decisiones pendientes\n\n1. **Tres.**\n",
        'docs/06-ley-21719.md' => "# 06\n\n## 1. Registro\n\n| Tratamiento | Tablas |\n|---|---|\n| envío | `send_log` |\n\n## 3. Puntos\n\n1. **Uno.**\n2. **Dos.**\n\n## 4. Preguntas\n\n1. **P.**\n",
    ];
    return new Documentos(array_replace($textos, $cambios));
}

function falla(object $comprobacion, Documentos $docs, string $fragmento): bool
{
    $r = $comprobacion->ejecutar($docs);
    return !$r->esOk() && str_contains(implode("\n", $r->detalle), $fragmento);
}

// Los de ejemplo pasan todo.
foreach (Comprobador::correr(base()) as $nombre => $r) {
    prueba("base coherente: $nombre " . implode('; ', $r->detalle), $r->esOk());
}

// Numeración
$roto = str_replace("2. **Dos.**\n\n## Decisiones pendientes", "3. **Dos.**\n\n## Decisiones pendientes", base()->texto('docs/05-riesgos-y-pendientes.md'));
prueba('numeración con hueco', falla(new NumeracionSecuencial(), base(['docs/05-riesgos-y-pendientes.md' => $roto]), 'decisiones tomadas'));

// Referencias
$cita = str_replace('2. **Dos.**', '2. **Dos.** ver decisión 9.', base()->texto('docs/05-riesgos-y-pendientes.md'));
prueba('cita a decisión inexistente', falla(new ReferenciasCruzadas(), base(['docs/05-riesgos-y-pendientes.md' => $cita]), 'decisión 9'));
$fila = str_replace('fila 1', 'fila 8', base()->texto('docs/05-riesgos-y-pendientes.md'));
prueba('cita a fila inexistente', falla(new ReferenciasCruzadas(), base(['docs/05-riesgos-y-pendientes.md' => $fila]), 'fila 8'));
$ruta = str_replace('2. **Dos.**', '2. **Dos.** ver docs/99-nada.md.', base()->texto('docs/05-riesgos-y-pendientes.md'));
prueba('cita a archivo inexistente', falla(new ReferenciasCruzadas(), base(['docs/05-riesgos-y-pendientes.md' => $ruta]), 'docs/99-nada.md'));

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

// Índice y ubicaciones
$indice = new Indice(base());
prueba('índice: filas de docs/00', $indice->filasDe00() === [1, 2, 3]);
prueba('índice: decisiones y pendientes', $indice->decisiones() === [1, 2] && $indice->pendientes() === [1]);
prueba('índice: puntos y preguntas', $indice->puntos() === [1, 2] && $indice->preguntas() === [1]);
prueba('ubicación', base()->ubicacion('docs/x.md', "a\nb", 2) === 'docs/x.md:2' && Documentos::enLinea('docs/x.md', 7) === 'docs/x.md:7');

prueba('índice: tablas', $indice->tablasDelModelo() === ['send_log'] && $indice->tablasConPlazo() === ['send_log'] && $indice->tablasEnRegistro() === ['send_log']);
prueba('índice: filas abiertas y citadas', $indice->filasAbiertas() === [2] && $indice->filasCitadasComoAbiertas() === [2]);
prueba('índice: sin nota de abiertas', (new Indice(base(['docs/00-inconsistencias.md' => "| 1 | a | Resuelta |\n"])))->filasCitadasComoAbiertas() === null);
prueba('diferencias', Diferencias::faltantes([1, 2, 3], [2], 'falta %s') === ['falta 1', 'falta 3'] && Diferencias::faltantes(['a'], ['a'], 'x %s') === []);

// Markdown
prueba('celdas', Markdown::celdas('| a | `b` | c |') === ['a', '`b`', 'c']);
prueba('coincidencias', Markdown::coincidencias('/x(\\d)/', "ax1 bx2", 1) === [['1', 2], ['2', 6]] && Markdown::coincidencias('/z/', 'a') === []);
prueba('línea', Markdown::lineaDe("a\nb\nc", 4) === 3);

echo $fallos === 0 ? "$total pruebas, todas bien.\n" : "$fallos de $total pruebas fallaron.\n";
exit($fallos === 0 ? 0 : 1);
