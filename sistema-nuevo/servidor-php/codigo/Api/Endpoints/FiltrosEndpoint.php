<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Api\FiltroValidacion;
use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Datos\AlmacenFiltros;
use SistemaNuevo\Datos\ConexionBd;

/** Endpoints /api/filtros y /api/filtros/{id}. */
final class FiltrosEndpoint
{
    public static function atender(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $almacen = new AlmacenFiltros(ConexionBd::obtener());
            Respuestas::responder($almacen->obtenerTodos());
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Respuestas::exigirCsrf()) {
                return;
            }

            $body = Respuestas::cuerpoJson();

            $nombre = is_string($body['nombre'] ?? null) ? trim($body['nombre']) : '';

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

            $almacen = new AlmacenFiltros(ConexionBd::obtener());
            $id = $almacen->crear($nombre, $scope, $ageMin, $ageMax, $gender, $tipoAccion);
            Respuestas::responder(['id' => $id, 'ok' => true]);
            return;
        }

        Respuestas::metodoNoPermitido();
    }

    public static function eliminar(int $id): void
    {
        if (!Respuestas::exigirMetodo('DELETE') || !Respuestas::exigirCsrf()) {
            return;
        }

        $almacen = new AlmacenFiltros(ConexionBd::obtener());
        if ($almacen->eliminar($id)) {
            Respuestas::responder(['ok' => true]);
        } else {
            Respuestas::error(404, 'filtro_no_encontrado', 'filtro no encontrado');
        }
    }
}
