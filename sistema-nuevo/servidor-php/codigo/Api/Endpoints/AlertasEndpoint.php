<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Alertas\AlmacenAlertas;
use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Datos\AlmacenConfiguracion;
use SistemaNuevo\Datos\ConexionBd;

/**
 * Endpoint: /api/alerts. Anomalías proactivas según configuración. Cada tipo habilitado llega bajo el mismo id que en
 * /api/alerts-config (ip_pais, cambio_pais) y con la misma forma (ver AlmacenAlertas::alerta()).
 */
final class AlertasEndpoint
{
    public static function mostrar(): void
    {
        $pdo = ConexionBd::obtener();
        $almacen = new AlmacenConfiguracion($pdo);
        $alertasStore = new AlmacenAlertas($pdo);
        $alertas = [];

        if ($almacen->esAlertaHabilitada('ip_pais')) {
            $alertas['ip_pais'] = $alertasStore->ipMismatches();
        }

        if ($almacen->esAlertaHabilitada('cambio_pais')) {
            $alertas['cambio_pais'] = $alertasStore->cambiosPaisImposibles($almacen->obtenerUmbral());
        }

        Respuestas::responder($alertas);
    }
}
