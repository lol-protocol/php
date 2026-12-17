<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Api\Peticion;
use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Datos\AlmacenConfiguracion;

/** Endpoint /api/alerts-config. */
final class AlertasConfigEndpoint
{
    public const TIPOS_VALIDOS = ['ip_pais', 'cambio_pais'];

    public static function atender(): void
    {
        Peticion::despachar([
            'GET' => self::mostrar(...),
            'POST' => self::guardar(...),
        ]);
    }

    private static function mostrar(): void
    {
        $almacen = AlmacenConfiguracion::abrir();
        Respuestas::responder([
            'alertas' => [
                'ip_pais' => $almacen->esAlertaHabilitada('ip_pais'),
                'cambio_pais' => $almacen->esAlertaHabilitada('cambio_pais'),
            ],
            'umbral' => $almacen->obtenerUmbral(),
        ]);
    }

    private static function guardar(): void
    {
        $body = Peticion::cuerpoJson();
        $almacen = AlmacenConfiguracion::abrir();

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
    }
}
