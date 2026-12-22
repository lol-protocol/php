<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Privacidad;
use PHPUnit\Framework\TestCase;

/** Lo común de las pruebas de las expresiones SQL de Privacidad: el entorno limpio y los alias que deben rechazar. */
abstract class PruebaDePrivacidadSql extends TestCase
{
    protected function tearDown(): void
    {
        putenv('OWNER_TOKEN');
        unset($_SERVER['HTTP_AUTHORIZATION']);
    }

    /** @return array<string, array{string}> */
    public static function aliasInvalidos(): array
    {
        return [
            'vacío' => [''],
            'con espacio' => ['p x'],
            'inyección' => ['p; DROP TABLE personas; --'],
            'con punto' => ['a.b'],
            'empieza con número' => ['1p'],
            'con comilla' => ["p'"],
        ];
    }
}
