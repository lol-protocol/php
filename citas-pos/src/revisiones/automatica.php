<?php

declare(strict_types=1);

/** El revisor automático: decide qué filas poner o cambiar en el registro de revisiones. Ver docs/REVISIONES.md. */

const REVISOR_AUTO = 'auto:revisar-auto';
const MIN_ACUERDO_POR_DEFECTO = 90.0;
const NOTA_DE_OBSOLETA = 'El revisor automático ya no puede comprobarlo: la cita ya no está verificada, no tiene texto o etiquetas, o falta el segundo etiquetador. Hay que volver a revisarla.';

/**
 * Los elementos que una persona dejó en «corregir» o «dudoso»: el revisor automático no los toca.
 *
 * @param list<list<string>> $filas
 * @return array<string, string> clave del elemento => revisor
 */
function bloqueadosPorPersona(array $filas): array
{
    $bloqueados = [];
    foreach ($filas as $fila) {
        if (esFilaDeRevisionCompleta($fila) && revisorDeFila($fila) !== REVISOR_AUTO && in_array(veredictoDeFila($fila), VEREDICTOS_QUE_BLOQUEAN, true)) {
            $bloqueados[claveDeFila($fila)] = revisorDeFila($fila);
        }
    }
    return $bloqueados;
}

/**
 * Posición de la fila del revisor automático para esa clave, o null.
 *
 * @param list<list<string>> $filas
 */
function posicionDeFilaAutomatica(array $filas, string $clave): ?int
{
    $donde = null;
    foreach ($filas as $posicion => $fila) {
        if (esFilaDeRevisionCompleta($fila) && claveDeFila($fila) === $clave && revisorDeFila($fila) === REVISOR_AUTO) {
            $donde = $posicion;
        }
    }
    return $donde;
}

/**
 * Lo que decide el revisor automático de una cita verificada con texto, por alcance: [veredicto, nota], o null si no
 * hay con qué comparar (las etiquetas sin segundo etiquetador).
 *
 * @param array<string, mixed> $cita
 * @param array{herramienta: string, etiquetas: array<string, list<array{string, string}>>}|null $segundo
 * @return array<string, array{string, string}|null> alcance => decisión
 */
function decisionesDeUnaCita(array $cita, ?array $segundo, float $minimo): array
{
    $decisiones = ['cita' => revisarTextoDeCita($cita)];
    if (is_array($cita['etiquetas'] ?? null)) {
        $decisiones['etiquetas'] = revisarEtiquetas($cita, $segundo, $minimo);
    }
    return $decisiones;
}

/**
 * Qué filas pondría o cambiaría el revisor automático.
 *
 * @param list<list<string>> $filas las filas actuales del registro
 * @param list<array<string, mixed>> $citas
 * @param array{herramienta: string, etiquetas: array<string, list<array{string, string}>>}|null $segundo
 * @return array{filas: list<list<string>>, avisos: list<string>, pendientes: int}
 */
function planearRevisionAutomatica(array $filas, array $citas, ?array $segundo, float $minimo, string $hoy): array
{
    $avisos = [];
    $pendientes = 0;
    $bloqueados = bloqueadosPorPersona($filas);
    $vigentes = []; // los elementos que el revisor automático sabe comprobar hoy (o que una persona dejó abiertos)

    foreach ($citas as $cita) {
        if (($cita['estado'] ?? null) !== 'verificada' || !esTextoNoVacio($cita['texto'] ?? null) || !is_string($cita['id'] ?? null) || !is_string($cita['idioma'] ?? null)) {
            continue; // sin id o idioma que sean texto no hay clave de fila: bin/comprobar-citas.php lo señala
        }
        foreach (decisionesDeUnaCita($cita, $segundo, $minimo) as $alcance => $decision) {
            $clave = claveDeElemento($cita['idioma'], $alcance, $cita['id']);
            if ($decision === null) {
                $avisos[] = "SIN COMPARAR  {$cita['id']} ($alcance): falta el segundo etiquetador.";
                continue;
            }
            $vigentes[$clave] = true;
            if (isset($bloqueados[$clave])) {
                $avisos[] = "BLOQUEADA     {$cita['id']} ($alcance): {$bloqueados[$clave]} la dejó abierta; el revisor automático no la toca.";
                continue;
            }
            [$veredicto, $nota] = $decision;
            $nueva = filaDeRevision($cita['idioma'], $alcance, $cita['id'], $veredicto, REVISOR_AUTO, $hoy, $nota);
            $donde = posicionDeFilaAutomatica($filas, $clave);
            if ($donde !== null && veredictoDeFila($filas[$donde]) === $veredicto && notaDeFila($filas[$donde]) === $nota) {
                continue; // ya está al día; la fecha no cuenta
            }
            $pendientes++;
            $avisos[] = ($donde === null ? 'PONER         ' : 'CAMBIAR       ') . "{$cita['id']} ($alcance): $veredicto. $nota";
            if ($donde === null) {
                $filas[] = $nueva;
            } else {
                $filas[$donde] = $nueva;
            }
        }
    }

    // Un «correcto» suyo que ya no se puede volver a comprobar no se queda aprobando: pasa a «dudoso» hasta que se
    // vuelva a revisar.
    foreach ($filas as $posicion => $fila) {
        if (esFilaDeRevisionCompleta($fila) && revisorDeFila($fila) === REVISOR_AUTO && in_array(veredictoDeFila($fila), VEREDICTOS_QUE_APRUEBAN, true) && !isset($vigentes[claveDeFila($fila)])) {
            $pendientes++;
            $avisos[] = "OBSOLETA      {$fila[2]} ({$fila[1]}): el «correcto» automático ya no se puede comprobar; pasa a dudoso.";
            $filas[$posicion] = filaDeRevision($fila[0], $fila[1], $fila[2], 'dudoso', REVISOR_AUTO, $hoy, NOTA_DE_OBSOLETA);
        }
    }
    return ['filas' => $filas, 'avisos' => $avisos, 'pendientes' => $pendientes];
}
