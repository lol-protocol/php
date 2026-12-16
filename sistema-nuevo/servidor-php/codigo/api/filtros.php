<?php

declare(strict_types=1);

use SistemaNuevo\Datos\AlmacenFiltros;
use SistemaNuevo\Datos\ConexionBd;

require_once __DIR__ . '/filtros-validacion.php';

function api_filtros(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $almacen = new AlmacenFiltros(ConexionBd::obtener());
        api_responder($almacen->obtenerTodos());
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!api_exigir_csrf()) {
            return;
        }

        $body = api_cuerpo_json();

        $nombre = is_string($body['nombre'] ?? null) ? trim($body['nombre']) : '';

        if ($nombre === '') {
            api_error(400, 'filtro_nombre_requerido', 'falta nombre del filtro');
            return;
        }
        if (mb_strlen($nombre) > 100) {
            api_error(400, 'filtro_nombre_largo', 'el nombre no puede superar los 100 caracteres');
            return;
        }

        $validado = validar_filtro_guardado($body);
        if (isset($validado['fallo'])) {
            api_error(400, $validado['fallo'][0], $validado['fallo'][1]);
            return;
        }
        ['scope' => $scope, 'age_min' => $ageMin, 'age_max' => $ageMax, 'gender' => $gender, 'tipo_accion' => $tipoAccion] = $validado['valores'];

        $almacen = new AlmacenFiltros(ConexionBd::obtener());
        $id = $almacen->crear($nombre, $scope, $ageMin, $ageMax, $gender, $tipoAccion);
        api_responder(['id' => $id, 'ok' => true]);
        return;
    }

    api_metodo_no_permitido();
}

function api_filtros_delete(int $id): void
{
    if (!api_exigir_metodo('DELETE') || !api_exigir_csrf()) {
        return;
    }

    $almacen = new AlmacenFiltros(ConexionBd::obtener());
    if ($almacen->eliminar($id)) {
        api_responder(['ok' => true]);
    } else {
        api_error(404, 'filtro_no_encontrado', 'filtro no encontrado');
    }
}
