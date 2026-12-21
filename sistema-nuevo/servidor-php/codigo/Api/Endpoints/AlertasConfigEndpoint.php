<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Api\AlertasConfigValidacion;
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
        $validado = AlertasConfigValidacion::validar(Peticion::cuerpoJson());
        if (isset($validado['fallo'])) {
            Respuestas::error(400, $validado['fallo'][0], $validado['fallo'][1]);
            return;
        }
        ['alertas' => $alertas, 'umbral' => $umbral] = $validado['valores'];

        $almacen = AlmacenConfiguracion::abrir();
        foreach ($alertas as $tipo => $habilitado) {
            $almacen->guardar('alerta_' . $tipo, $habilitado ? 'true' : 'false');
        }
        if ($umbral !== null) {
            $almacen->guardar('umbral_sensibilidad', (string) $umbral);
        }

        Respuestas::responder(['ok' => true]);
    }
}
