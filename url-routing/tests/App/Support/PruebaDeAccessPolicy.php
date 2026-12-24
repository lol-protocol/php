<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\AccessPolicy;
use PHPUnit\Framework\TestCase;
use Tests\Support\ConEntornoDeAcceso;

/** Lo común de las pruebas de AccessPolicy: el token de prueba, el entorno limpio antes y después, y cómo se arma una cabecera Basic. */
abstract class PruebaDeAccessPolicy extends TestCase
{
    use ConEntornoDeAcceso;

    protected const TOKEN = 'token-de-prueba-0123456789';

    protected static function basic(string $usuario, string $clave): string
    {
        return 'Basic ' . base64_encode("{$usuario}:{$clave}");
    }
}
