<?php

declare(strict_types=1);

use App\Support\Nucleo\ServiceLocator;

/*
 * The link helpers the views call: every URL of the site is built by UrlHelper, never written by hand.
 * Included by public/index.php: plain functions, no class, so Composer does not load it by itself.
 */

function enlace(string $tipo, int|string $id): string
{
    return ServiceLocator::getInstance()->getUrlHelper()->enlace($tipo, $id);
}

/**
 * @param array<string, int|string> $filtros type => id
 */
function filtrado(string $tipo, int|string $id, array $filtros): string
{
    return ServiceLocator::getInstance()->getUrlHelper()->filtrado($tipo, $id, $filtros);
}

function accion(string $tipo, int|string $id, int|string $codigo): string
{
    return ServiceLocator::getInstance()->getUrlHelper()->accion($tipo, $id, $codigo);
}

/**
 * @param list<string> $codes
 */
function enlaceLugar(array $codes): string
{
    return ServiceLocator::getInstance()->getUrlHelper()->enlaceLugar($codes);
}

/**
 * @param list<string> $codes
 */
function accionLugar(array $codes, int|string $codigo): string
{
    return ServiceLocator::getInstance()->getUrlHelper()->accionLugar($codes, $codigo);
}

function busqueda(int $digitos, string $texto = '', int $pagina = 1): string
{
    return ServiceLocator::getInstance()->getUrlHelper()->busqueda($digitos, $texto, $pagina);
}

function cuenta(int|string|null $codigo = null): string
{
    return ServiceLocator::getInstance()->getUrlHelper()->cuenta($codigo);
}
