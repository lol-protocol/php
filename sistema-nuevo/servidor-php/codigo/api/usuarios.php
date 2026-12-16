<?php

declare(strict_types=1);

use SistemaNuevo\Datos\AlmacenAcciones;
use SistemaNuevo\Datos\AlmacenDatos;
use SistemaNuevo\Datos\ConexionBd;

/** Endpoints de catálogo: /api/users (paginado, buscable), /api/groups, /api/action-types. */

const API_POR_PAGINA_DEFECTO = 20;
const API_POR_PAGINA_MAXIMO = 100;

function api_pagina_desde_query(): int
{
    return max(1, api_entero_de_query($_GET, 'page', 1));
}

function api_por_pagina_desde_query(): int
{
    $valor = api_entero_de_query($_GET, 'per_page', API_POR_PAGINA_DEFECTO);
    return min(API_POR_PAGINA_MAXIMO, max(1, $valor));
}

function api_users(): void
{
    $pagina = api_pagina_desde_query();
    $porPagina = api_por_pagina_desde_query();
    $busqueda = trim(api_texto_de_query($_GET, 'search'));

    $resultado = (new AlmacenDatos(ConexionBd::obtener()))->usersPage($pagina, $porPagina, $busqueda);

    api_responder([
        'items' => $resultado['items'],
        'pagination' => api_pagination_meta($resultado['total'], $pagina, $porPagina),
    ]);
}

function api_groups(): void
{
    api_responder((new AlmacenDatos(ConexionBd::obtener()))->groups());
}

function api_action_types(): void
{
    api_responder((new AlmacenAcciones(ConexionBd::obtener()))->tipos());
}
