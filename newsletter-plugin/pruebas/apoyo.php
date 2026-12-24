<?php

declare(strict_types=1);

// Apoyo de las pruebas: el contador, `prueba()`, los documentos de ejemplo y `falla()`.

use LolProtocol\NewsletterPlugin\Docs\Comprobacion;
use LolProtocol\NewsletterPlugin\Docs\Documentos;
use LolProtocol\NewsletterPlugin\Docs\Patron;
use LolProtocol\NewsletterPlugin\Docs\Rutas;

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

/**
 * Documentos mínimos y coherentes; cada prueba rompe una cosa.
 * @param array<string,string> $cambios documentos que reemplazan a los de ejemplo
 */
function base(array $cambios = []): Documentos
{
    $textos = [
        Rutas::D00 => "# 00\n\n| # | Qué | Estado |\n|---|---|---|\n| 1 | a | Resuelta |\n| 2 | b | Propuesta |\n| 3 | c | Reemplazada por la 2 |\n\n- Quedan abiertas: la 2.\n",
        Rutas::D01 => "# 01\n\n## 10. Plazos\n\n| Dato | Plazo |\n|---|---|\n| `send_log` | 1 año |\n",
        Rutas::D02 => "# 02\n\n## 3. Modelo\n\n- `send_log(id, user_id)`\n\n## 4. Otro\n",
        Rutas::D05 => "# 05\n\n## Decisiones tomadas\n\n1. **Una.** Ver docs/00-inconsistencias.md, fila 1.\n2. **Dos.**\n\n## Decisiones pendientes\n\n1. **Tres.**\n",
        Rutas::D06 => "# 06\n\n## 1. Registro\n\n| Tratamiento | Tablas |\n|---|---|\n| envío | `send_log` |\n\n## 3. Puntos\n\n1. **Uno.**\n2. **Dos.**\n\n## 4. Preguntas\n\n1. **P.**\n",
    ];
    return new Documentos(array_replace($textos, $cambios));
}

function falla(Comprobacion $comprobacion, Documentos $docs, string $fragmento): bool
{
    $r = $comprobacion->ejecutar($docs);
    return !$r->esOk() && str_contains(implode("\n", $r->detalle), $fragmento);
}

/** Lo contrario de `falla()`: la comprobación no encuentra ningún problema. */
function pasa(Comprobacion $comprobacion, Documentos $docs): bool
{
    return $comprobacion->ejecutar($docs)->esOk();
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

/** Los documentos de verdad de la carpeta, para comparar el código con lo que dicen. */
function reales(): Documentos
{
    return Documentos::desdeCarpeta(dirname(__DIR__));
}

/**
 * Los números que un patrón encuentra en docs/01, para comprobar que el código usa los mismos.
 * @return list<int>
 */
function enPoliticas(string $patron): array
{
    return Patron::numeros($patron, reales()->texto(Rutas::D01));
}

/**
 * ¿La función lanza esa excepción? Otra distinta sigue su curso y corta las pruebas.
 * @param class-string<Throwable> $excepcion
 */
function lanza(string $excepcion, callable $funcion): bool
{
    try {
        $funcion();
    } catch (Throwable $e) {
        return $e instanceof $excepcion ? true : throw $e;
    }
    return false;
}
