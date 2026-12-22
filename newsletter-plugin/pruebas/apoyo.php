<?php

declare(strict_types=1);

// Apoyo de las pruebas: el contador, `prueba()`, los documentos de ejemplo y `falla()`.

use LolProtocol\NewsletterPlugin\Docs\Comprobacion;
use LolProtocol\NewsletterPlugin\Docs\Documentos;

/** Cuántas pruebas corrieron y cuántas fallaron. */
final class Contador
{
    public static int $total = 0;
    public static int $fallos = 0;
}

function prueba(string $nombre, bool $condicion): void
{
    Contador::$total++;
    if (!$condicion) {
        Contador::$fallos++;
        echo "FALLA: $nombre\n";
    }
}

/** Documentos mínimos y coherentes; cada prueba rompe una cosa. */
/** @param array<string,string> $cambios documentos que reemplazan a los de ejemplo */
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

function falla(Comprobacion $comprobacion, Documentos $docs, string $fragmento): bool
{
    $r = $comprobacion->ejecutar($docs);
    return !$r->esOk() && str_contains(implode("\n", $r->detalle), $fragmento);
}

/** Los documentos de ejemplo con un texto cambiado en uno de ellos: `buscar` pasa a `poner`. */
function editado(string $ruta, string $buscar, string $poner): Documentos
{
    return base([$ruta => str_replace($buscar, $poner, base()->texto($ruta))]);
}

/** Una prueba que compara el resultado con lo esperado y, si falla, muestra los dos. */
function igual(string $nombre, mixed $esperado, mixed $real): void
{
    prueba($nombre, $esperado === $real);
    if ($esperado !== $real) {
        echo '  esperado: ' . json_encode($esperado, JSON_UNESCAPED_UNICODE) . "\n  real:     " . json_encode($real, JSON_UNESCAPED_UNICODE) . "\n";
    }
}
