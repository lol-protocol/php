<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Support\Privacidad;
use Tests\Support\PruebaDePrivacidad;

/** Lo común de las pruebas de las personas solo de colecciones privadas: Manuel, sus colecciones y la vista del visitante. */
abstract class PruebaDePrivadasRepositories extends PruebaDePrivacidad
{
    protected const MANUEL = 6128473110;

    protected const PUBLICA = 1048293;
    protected const PRIVADA = 1048294;

    protected static function visita(): Privacidad
    {
        return self::publica();
    }
}
