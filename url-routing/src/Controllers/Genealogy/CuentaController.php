<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy;

use App\Controllers\BaseController;
use App\Controllers\Genealogy\Cuenta\DecisionEnviada;
use App\Controllers\Genealogy\Cuenta\Listados;
use App\Controllers\Genealogy\Cuenta\Revision;
use App\Controllers\Genealogy\Cuenta\Solicitudes;

/**
 * Account area (/0/) — there are no user accounts, so this is a fixed account
 * (DEFAULT_USER_ID), not a per-session one. It shows that user's e-mail and
 * contributions, so only the owner may open it, and this is
 * where the owner logs in: anyone else is asked for the token (401).
 */
class CuentaController extends BaseController
{
    use DecisionEnviada;
    use Listados;
    use Revision;
    use Solicitudes;

    /**
     * @param array<string, mixed> $params
     */
    public function index(array $params = []): string
    {
        return $this->pedirPropietario(fn() => $this->conUsuario('genealogy/cuenta/index'));
    }
}
