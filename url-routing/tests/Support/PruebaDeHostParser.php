<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Framework\TestCase;

/**
 * Lo común de las pruebas de HostParser: las constantes y los ayudantes que comparten.
 */
abstract class PruebaDeHostParser extends TestCase
{
    protected function setUp(): void
    {
        putenv('IDIOMAS_ACTIVOS');
        $_SERVER['HTTP_HOST'] = 'tudominio.com';
        $_SERVER['SERVER_PORT'] = '80';
        unset($_SERVER['HTTPS']);
    }

    protected function tearDown(): void
    {
        putenv('IDIOMAS_ACTIVOS');
        unset($_SERVER['HTTP_HOST'], $_SERVER['SERVER_PORT']);
    }
}
