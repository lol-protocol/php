<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Alertas\AlmacenAlertas;
use SistemaNuevo\Api\AlertasConfigValidacion;
use SistemaNuevo\Api\Peticion;
use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Datos\AlmacenConfiguracion;

/** Endpoint /api/alerts-config. */
final class AlertasConfigEndpoint
{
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
            'alertas' => array_combine(AlmacenAlertas::TIPOS, array_map($almacen->esAlertaHabilitada(...), AlmacenAlertas::TIPOS)),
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

        $valores = [];
        foreach ($alertas as $tipo => $habilitado) {
            $valores['alerta_' . $tipo] = $habilitado ? 'true' : 'false';
        }
        if ($umbral !== null) {
            $valores['umbral_sensibilidad'] = (string) $umbral;
        }
        AlmacenConfiguracion::abrir()->guardarVarias($valores);

        Respuestas::responder(['ok' => true]);
    }
}
