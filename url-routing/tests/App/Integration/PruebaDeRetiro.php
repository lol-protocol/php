<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\TestCase;
use Tests\Support\ConPeticiones;

/** Lo común de las pruebas de /r/{id}/: su propia base, el token del propietario y un pedido válido. */
abstract class PruebaDeRetiro extends TestCase
{
    use ConPeticiones;

    protected const PREFIJO_DE_LA_BASE = 'url-routing-retiro';
    protected const HOST = 'tudominio.local';
    protected const TOKEN = 'token-de-prueba-0123456789';
    protected const JUAN = '/6128473105/';
    protected const PEDIR = '/r/6128473105/';

    protected function entornoBase(): array
    {
        return ['OWNER_TOKEN' => self::TOKEN];
    }

    protected function pedidoValido(string $token): array
    {
        return ['csrf_token' => $token, 'motivo' => 'me_nombra', 'detalle' => 'Dice que estafé a mi familia: es falso.', 'contacto' => 'ana@example.com'];
    }
}
