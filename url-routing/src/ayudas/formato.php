<?php

declare(strict_types=1);

use App\Support\Dominio\Format;

/* Fechas, años de vida y dinero tal como se leen en el idioma de la petición. */

function fecha(?string $valor): string
{
    return Format::fecha($valor, get_locale());
}

function vida(?string $nacimiento, ?string $defuncion): string
{
    return Format::vida($nacimiento, $defuncion);
}

function dinero(int|string|null $centavos, string $moneda = 'MXN'): string
{
    return Format::dinero($centavos, $moneda);
}
