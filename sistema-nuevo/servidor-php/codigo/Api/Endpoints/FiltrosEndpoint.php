<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Api\Consulta;
use SistemaNuevo\Api\FiltroValidacion;
use SistemaNuevo\Api\Peticion;
use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Datos\AlmacenFiltros;

/** Endpoints /api/filtros y /api/filtros/{id}. */
final class FiltrosEndpoint
{
    public static function atender(): void
    {
        Peticion::despachar([
            'GET' => fn () => Respuestas::responder(AlmacenFiltros::abrir()->obtenerTodos()),
            'POST' => self::crear(...),
        ]);
    }

    private static function crear(): void
    {
        $body = Peticion::cuerpoJson();
        $nombre = trim(Consulta::texto($body, 'nombre'));

        if ($nombre === '') {
            Respuestas::error(400, 'filtro_nombre_requerido', 'falta nombre del filtro');
            return;
        }
        if (mb_strlen($nombre) > 100) {
            Respuestas::error(400, 'filtro_nombre_largo', 'el nombre no puede superar los 100 caracteres');
            return;
        }

        $validado = FiltroValidacion::validar($body);
        if (isset($validado['fallo'])) {
            Respuestas::error(400, $validado['fallo'][0], $validado['fallo'][1]);
            return;
        }
        ['scope' => $scope, 'age_min' => $ageMin, 'age_max' => $ageMax, 'gender' => $gender, 'tipo_accion' => $tipoAccion] = $validado['valores'];

        $id = AlmacenFiltros::abrir()->crear($nombre, $scope, $ageMin, $ageMax, $gender, $tipoAccion);
        Respuestas::responder(['id' => $id, 'ok' => true]);
    }

    public static function eliminar(int $id): void
    {
        if (!Peticion::exigirMutacion('DELETE')) {
            return;
        }

        $almacen = AlmacenFiltros::abrir();
        if ($almacen->eliminar($id)) {
            Respuestas::responder(['ok' => true]);
        } else {
            Respuestas::error(404, 'filtro_no_encontrado', 'filtro no encontrado');
        }
    }
}
