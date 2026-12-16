<?php

declare(strict_types=1);

/**
 * «Hoy», para las fechas y para el año de corte de los derechos. La variable CITAS_POS_HOY (AAAA-MM-DD) lo fija:
 * las pruebas la usan para no depender del reloj.
 */
function fechaDeHoy(): DateTimeImmutable
{
    $fijada = getenv('CITAS_POS_HOY');
    if ($fijada === false || $fijada === '') {
        return new DateTimeImmutable('today');
    }
    $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $fijada);
    if ($fecha === false || $fecha->format('Y-m-d') !== $fijada) {
        throw new RuntimeException('CITAS_POS_HOY debe ser AAAA-MM-DD, y es «' . $fijada . '».');
    }
    return $fecha;
}

function esFechaValida(mixed $valor): bool
{
    if (!is_string($valor)) {
        return false;
    }
    $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
    return $fecha !== false && $fecha->format('Y-m-d') === $valor;
}

/** Una fecha AAAA-MM-DD válida que no es posterior a hoy. */
function esFechaNoFutura(mixed $valor): bool
{
    return esFechaValida($valor) && $valor <= fechaDeHoy()->format('Y-m-d');
}

/**
 * El último año de fallecimiento que da una obra libre aun con vida+100, el plazo más largo de copyright-laws/: la
 * obra de quien murió en el año A es libre desde el 1 de enero de A+101. En 2026, 1925. Avanza un año cada 1 de enero.
 */
function ultimoAnioDeFallecimiento(): int
{
    return (int) fechaDeHoy()->format('Y') - 101;
}
