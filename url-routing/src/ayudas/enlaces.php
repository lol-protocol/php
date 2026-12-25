<?php

declare(strict_types=1);

use App\Support\Nucleo\ServiceLocator;

/* Los enlaces del sitio: cada función delega en el UrlHelper de la petición. */

function enlace(string $tipo, int|string $id): string
{
    return ServiceLocator::getInstance()->ayudaDeUrl()->enlace($tipo, $id);
}

/**
 * @param array<string, int|string> $filtros type => id
 */
function filtrado(string $tipo, int|string $id, array $filtros): string
{
    return ServiceLocator::getInstance()->ayudaDeUrl()->filtrado($tipo, $id, $filtros);
}

function accion(string $tipo, int|string $id, int|string $codigo): string
{
    return ServiceLocator::getInstance()->ayudaDeUrl()->accion($tipo, $id, $codigo);
}

/**
 * @param list<string> $codes
 */
function enlaceLugar(array $codes): string
{
    return ServiceLocator::getInstance()->ayudaDeUrl()->enlaceLugar($codes);
}

/**
 * @param list<string> $codes
 */
function accionLugar(array $codes, int|string $codigo): string
{
    return ServiceLocator::getInstance()->ayudaDeUrl()->accionLugar($codes, $codigo);
}

function busqueda(int $digitos, string $texto = '', int $pagina = 1): string
{
    return ServiceLocator::getInstance()->ayudaDeUrl()->busqueda($digitos, $texto, $pagina);
}

function cuenta(int|string|null $codigo = null): string
{
    return ServiceLocator::getInstance()->ayudaDeUrl()->cuenta($codigo);
}
