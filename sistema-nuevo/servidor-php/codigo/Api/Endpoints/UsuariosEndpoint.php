<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Api\Consulta;
use SistemaNuevo\Api\Paginacion;
use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Datos\AlmacenAcciones;
use SistemaNuevo\Datos\AlmacenDatos;

/** Endpoints de catálogo: /api/users (paginado, buscable), /api/groups, /api/action-types. */
final class UsuariosEndpoint
{
    public static function usuarios(): void
    {
        $pagina = Paginacion::pagina();
        $porPagina = Paginacion::porPagina();
        $busqueda = trim(Consulta::texto($_GET, 'search'));

        $resultado = AlmacenDatos::abrir()->usersPage($pagina, $porPagina, $busqueda);

        Respuestas::responder([
            'items' => $resultado['items'],
            'pagination' => Consulta::paginacion($resultado['total'], $pagina, $porPagina),
        ]);
    }

    public static function grupos(): void
    {
        Respuestas::responder(AlmacenDatos::abrir()->groups());
    }

    public static function tiposDeAccion(): void
    {
        Respuestas::responder(AlmacenAcciones::abrir()->tipos());
    }
}
