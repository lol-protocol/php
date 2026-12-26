<?php

declare(strict_types=1);

// Los helpers de las vistas para las variaciones (vs. el periodo anterior) y los colores de las cohortes.

/** % de cambio de anterior a actual, o null si no hay base para comparar. */
function variacion_pct(float $actual, float $anterior): ?float
{
    if ($anterior <= 0.0) {
        return null;
    }
    return ($actual - $anterior) / $anterior * 100;
}

/** @return array{0: string, 1: string} [fondo, texto] segun intensidad, para el heatmap de cohortes. */
function color_celda_cohorte(float $pct): array
{
    return match (true) {
        $pct <= 0 => ['var(--gridline)', 'var(--text-muted)'],
        // En los dos tonos claros el texto es oscuro en ambos temas: en blanco no llegaba al contraste minimo.
        $pct < 25 => ['var(--seq-250)', '#0b0b0b'],
        $pct < 50 => ['var(--seq-350)', '#0b0b0b'],
        $pct < 75 => ['var(--seq-450)', '#fff'],
        default => ['var(--seq-600)', '#fff'],
    };
}

/**
 * Badge de comparacion contra una base (periodo anterior, año anterior,
 * etc.), coloreado segun si subir es bueno para esa metrica. $unidad va
 * pegado al numero tal cual (ej. '%' sin espacio, ' pp' con espacio para
 * puntos porcentuales).
 */
function insignia_de_variacion(?float $pct, bool $subirEsBueno = true, string $etiqueta = 'vs. período anterior', string $unidad = '%'): string
{
    if ($pct === null) {
        return '<span class="delta">Sin datos para comparar (' . e($etiqueta) . ')</span>';
    }
    $bueno = $subirEsBueno ? $pct >= 0 : $pct <= 0;
    $clase = $bueno ? 'good' : 'critical';
    $signo = $pct >= 0 ? '+' : '';
    return '<span class="delta ' . $clase . '">' . $signo . number_format($pct, 1) . $unidad . ' ' . e($etiqueta) . '</span>';
}

/**
 * Un porcentaje listo para mostrar: el numero con los decimales pedidos y el signo, pegado ('62.5%'). $valor ya viene en porcentaje
 * (0 a 100), no como fraccion. Es la forma unica de escribir un porcentaje en las pantallas.
 */
function porcentaje(float $valor, int $decimales = 1): string
{
    return number_format($valor, $decimales) . '%';
}

/** $parte como porcentaje de $total, o '0%' si no hay total (una division entre cero no es un error: es "ninguno"). */
function porcentaje_de(float $parte, float $total, int $decimales = 1): string
{
    return $total > 0 ? porcentaje($parte / $total * 100, $decimales) : '0%';
}

/** Las dos insignias de un indicador del tablero: contra el periodo anterior y contra el mismo del año anterior. */
function comparaciones(?float $contraElPeriodo, ?float $contraElAnio, string $unidad = '%'): string
{
    return insignia_de_variacion($contraElPeriodo, unidad: $unidad) . "\n"
        . insignia_de_variacion($contraElAnio, etiqueta: 'vs. año anterior', unidad: $unidad);
}
