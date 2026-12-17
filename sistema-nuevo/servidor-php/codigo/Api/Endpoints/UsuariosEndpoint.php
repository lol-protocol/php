<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Api\Consulta;
use SistemaNuevo\Api\Paginacion;
use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Datos\AlmacenAcciones;
use SistemaNuevo\Datos\AlmacenDatos;
use SistemaNuevo\Datos\ConexionBd;

/** Endpoints de catálogo: /api/users (paginado, buscable), /api/groups, /api/action-types. */
final class UsuariosEndpoint
{
    public static function usuarios(): void
    {
        $pagina = Paginacion::pagina();
        $porPagina = Paginacion::porPagina();
        $busqueda = trim(Consulta::texto($_GET, 'search'));

        $resultado = (new AlmacenDatos(ConexionBd::obtener()))->usersPage($pagina, $porPagina, $busqueda);

        Respuestas::responder([
            'items' => $resultado['items'],
            'pagination' => Consulta::paginacion($resultado['total'], $pagina, $porPagina),
        ]);
    }

    public static function grupos(): void
    {
        Respuestas::responder((new AlmacenDatos(ConexionBd::obtener()))->groups());
    }

    public static function tiposDeAccion(): void
    {
        Respuestas::responder((new AlmacenAcciones(ConexionBd::obtener()))->tipos());
    }
}
