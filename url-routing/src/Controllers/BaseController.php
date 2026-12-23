<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\Concerns\ConBusqueda;
use App\Controllers\Concerns\ConFormulario;
use App\Controllers\Concerns\ConLimites;
use App\Controllers\Concerns\ConListado;
use App\Controllers\Concerns\ConPeticion;
use App\Controllers\Concerns\ConPropietario;
use App\Controllers\Concerns\ConRespuestas;
use App\Support\Datos\Database;
use App\Support\Nucleo\ServiceLocator;

/**
 * What every controller shares. The behaviour is in the traits of Controllers/Concerns/, one per job: who is asking
 * (ConPropietario), what the request carries (ConPeticion), the forms (ConFormulario), the answers (ConRespuestas), and the search and its
 * listing (ConBusqueda, ConListado), and the hourly limits of the public forms (ConLimites).
 */
class BaseController
{
    use ConPropietario;
    use ConPeticion;
    use ConFormulario;
    use ConRespuestas;
    use ConBusqueda;
    use ConListado;
    use ConLimites;

    /**
     * This app has no user accounts: it's a single-tenant addon, not a
     * multi-user product, so account pages act on a fixed user
     * instead of a session identity. Those pages hold that user's
     * personal data, so they are owner-only (see AccessPolicy).
     */
    protected const DEFAULT_USER_ID = 1;

    /** Rows per page of the listing/search page (see listadoDeBusqueda()). */
    protected const POR_PAGINA = 50;

    protected function db(): Database
    {
        return ServiceLocator::getInstance()->getDatabase();
    }
}
