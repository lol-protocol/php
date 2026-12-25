<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Alertas\AlmacenAlertas;
use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Datos\AlmacenConfiguracion;
use SistemaNuevo\Datos\ConexionBd;

/**
 * Endpoint: /api/alerts. Anomalías proactivas según configuración. Cada tipo habilitado llega bajo el mismo id que en
 * /api/alerts-config (ip_pais, cambio_pais) y con la misma forma (ver Alertas/FormaAlerta.php).
 */
final class AlertasEndpoint
{
    public static function mostrar(): void
    {
        $pdo = ConexionBd::obtener();
        // Objeto aunque no haya ningún tipo habilitado: un array vacío saldría como [] y la respuesta es {tipo: alerta}.
        Respuestas::responder((object) (new AlmacenAlertas($pdo))->activas(new AlmacenConfiguracion($pdo)));
    }
}
