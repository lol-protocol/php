<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Api\Alcance;
use SistemaNuevo\Api\Consulta;
use SistemaNuevo\Api\InterruptoresApi;
use SistemaNuevo\Api\LineaTiempoCohortes;
use SistemaNuevo\Api\Paginacion;
use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Datos\AlmacenAcciones;
use SistemaNuevo\Datos\AlmacenDatos;
use SistemaNuevo\Datos\ConexionBd;
use SistemaNuevo\Estadisticas\Universo;

/** Endpoint principal: /api/timeline. Paginado y filtrable por tipo de acción. */
final class LineaTiempoEndpoint
{
    /**
     * El universo de comparación que pide la query del timeline (?scope=&age_min=&age_max=&gender=): los países del scope, la
     * edad y el género, sin el usuario que se está mirando ($excluirUsuario).
     *
     * @param array<string,mixed> $query
     * @param array{presets: list<array{key: string, label: string, countries: list<string>}>, countries: array<string,string>} $groups lo que devuelve AlmacenDatos::groups()
     */
    public static function universoDesdeQuery(array $query, array $groups, string $excluirUsuario): Universo
    {
        return new Universo(
            Alcance::paisesDelAlcance(Consulta::texto($query, 'scope', 'all'), $groups),
            Consulta::entero($query, 'age_min', 0),
            Consulta::entero($query, 'age_max', 150),
            Consulta::texto($query, 'gender', 'all'),
            $excluirUsuario
        );
    }

    public static function mostrar(): void
    {
        $userId = Consulta::texto($_GET, 'user_id');
        if ($userId === '') {
            Respuestas::error(400, 'user_id_requerido', 'user_id es requerido');
            return;
        }

        $pdo = ConexionBd::obtener();
        $datos = new AlmacenDatos($pdo);
        $acciones = new AlmacenAcciones($pdo);

        $user = $datos->userById($userId);
        if ($user === null) {
            Respuestas::error(404, 'usuario_no_encontrado', 'usuario no encontrado');
            return;
        }

        $groups = $datos->groups();
        $scope = Consulta::texto($_GET, 'scope', 'all');
        $universo = self::universoDesdeQuery($_GET, $groups, $userId);

        $tipoRaw = trim(Consulta::texto($_GET, 'type'));
        $tipo = ($tipoRaw === '' || $tipoRaw === 'all') ? null : $tipoRaw;

        $pagina = Paginacion::pagina();
        $porPagina = Paginacion::porPagina();

        $paginaAcciones = $acciones->pagina($userId, $tipo, $pagina, $porPagina);
        $cohortes = LineaTiempoCohortes::armar($paginaAcciones['items'], $user['country'], $universo, InterruptoresApi::encendida('gen.backoffice:comparacion'));

        Respuestas::responder([
            'user' => $user + ['country_name' => $groups['countries'][$user['country']] ?? $user['country']],
            'filters' => [
                'scope' => $scope,
                'scope_label' => Alcance::etiqueta($scope, $groups),
                'age_min' => $universo->edadMin,
                'age_max' => $universo->edadMax,
                'gender' => $universo->genero,
                'type' => $tipo ?? 'all',
            ],
            'pagination' => Consulta::paginacion($paginaAcciones['total'], $pagina, $porPagina),
            'chart' => $acciones->resumenDiario($userId, $tipo),
            'stats_service_available' => $cohortes['stats_service_available'],
            'timeline' => $cohortes['timeline'],
        ]);
    }
}
