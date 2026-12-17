<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Datos\AlmacenConfiguracion;
use SistemaNuevo\Datos\ConexionBd;

/** Endpoint /api/alerts-config. */
final class AlertasConfigEndpoint
{
    public const TIPOS_VALIDOS = ['ip_pais', 'cambio_pais'];

    public static function atender(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $almacen = new AlmacenConfiguracion(ConexionBd::obtener());
            Respuestas::responder([
                'alertas' => [
                    'ip_pais' => $almacen->esAlertaHabilitada('ip_pais'),
                    'cambio_pais' => $almacen->esAlertaHabilitada('cambio_pais'),
                ],
                'umbral' => $almacen->obtenerUmbral(),
            ]);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Respuestas::exigirCsrf()) {
                return;
            }

            $body = Respuestas::cuerpoJson();
            $almacen = new AlmacenConfiguracion(ConexionBd::obtener());

            if (isset($body['alertas'])) {
                foreach ($body['alertas'] as $tipo => $habilitado) {
                    if (in_array($tipo, self::TIPOS_VALIDOS, true)) {
                        $almacen->guardar('alerta_' . $tipo, $habilitado ? 'true' : 'false');
                    }
                }
            }

            if (isset($body['umbral'])) {
                $umbral = max(0, min(100, (int)$body['umbral']));
                $almacen->guardar('umbral_sensibilidad', (string)$umbral);
            }

            Respuestas::responder(['ok' => true]);
            return;
        }

        Respuestas::metodoNoPermitido();
    }
}
