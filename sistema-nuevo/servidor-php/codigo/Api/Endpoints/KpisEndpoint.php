<?php

declare(strict_types=1);

namespace SistemaNuevo\Api\Endpoints;

use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Datos\AlmacenKpis;

/** Endpoint: /api/kpis. Métricas agregadas para el dashboard inicial. */
final class KpisEndpoint
{
    public static function mostrar(): void
    {
        $almacen = AlmacenKpis::abrir();
        Respuestas::responder($almacen->resumen());
    }
}
