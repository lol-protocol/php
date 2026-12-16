<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Datos\AlmacenKpis;
use SistemaNuevo\Datos\ConexionBd;

/** Endpoint: /api/kpis. Métricas agregadas para el dashboard inicial. */
final class KpisEndpoint
{
    public static function mostrar(): void
    {
        $almacen = new AlmacenKpis(ConexionBd::obtener());
        Respuestas::responder($almacen->resumen());
    }
}
