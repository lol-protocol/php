<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Datos\Database;
use Tests\Support\PruebaDeSitio;

/** Lo que el token no cambia: tokens con dos puntos, páginas públicas, la búsqueda y la cuenta fija. */
final class AccesoDelPropietarioPaginasTest extends PruebaDeSitio
{

    /** The password may contain colons: only the first one separates the user name. */
    public function testATokenWithColonsWorksThroughBasicAuth(): void
    {
        $token = 'con:dos:puntos-0123456789';

        [$codigo] = $this->get(self::GENEALOGIA, '/0/', tokenConfigurado: $token, autorizacion: 'Basic ' . base64_encode("yo:{$token}"));

        $this->assertSame(200, $codigo);
    }

    public function testPublicPagesNeverNeedCredentials(): void
    {
        foreach (['/1048293/', '/1048293/1/', '/6128473105/', '/mx/jal/'] as $uri) {
            $this->assertSame(200, $this->get(self::GENEALOGIA, $uri)[0], "{$uri} without a token");
            $this->assertSame(200, $this->getConTokenConfigurado(self::GENEALOGIA, $uri)[0], "{$uri} with a token configured");
        }
    }

    public function testTheOwnerIsToldHowManyPersonasAreInNoTree(): void
    {
        $this->assertStringNotContainsString('no están en ninguna colección', $this->getComoPropietario(self::GENEALOGIA, '/0/1/')[1], 'the demo has none');

        $db = new Database('sqlite:' . self::$dir . '/genealogy.sqlite');
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos) VALUES (6128479777, 'Suelta', 'Prueba')");
        try {
            $this->assertStringContainsString('no están en ninguna colección: 1.', $this->getComoPropietario(self::GENEALOGIA, '/0/1/')[1]);
        } finally {
            $db->ejecutar('DELETE FROM personas WHERE id = 6128479777');
        }
    }

    public function testSearchDoesNotRevealPrivateColeccionesToVisitors(): void
    {
        [, $anonimo] = $this->get(self::GENEALOGIA, '/b/7/');
        $this->assertStringContainsString('Familia García', $anonimo);
        $this->assertStringNotContainsString('Borrador de Luis', $anonimo);

        [, $buscado] = $this->getConTokenConfigurado(self::GENEALOGIA, '/b/7/borrador/');
        $this->assertStringNotContainsString('Borrador de Luis', $buscado);

        [, $propietario] = $this->getComoPropietario(self::GENEALOGIA, '/b/7/');
        $this->assertStringContainsString('Borrador de Luis', $propietario);
        $this->assertStringContainsString('Familia García', $propietario);
    }

    /** The account pages act on a fixed account (BaseController::DEFAULT_USER_ID). */
    public function testAccountPagesShowTheFixedAccount(): void
    {
        [, $ordenes] = $this->getComoPropietario(self::POS, '/0/2/');
        $this->assertStringContainsString('4821937065182734', $ordenes);
        $this->assertStringNotContainsString('7305918264731590', $ordenes);

        [, $aportes] = $this->getComoPropietario(self::GENEALOGIA, '/0/2/');
        $this->assertStringContainsString('José García Álvarez', $aportes);
        $this->assertStringNotContainsString('Carlos García Martínez', $aportes);
    }

    /** The owner is not a special case for ids that don't exist: still a plain 404. */
    public function testTheOwnerStillGets404ForMissingOrders(): void
    {
        $this->assertSame(404, $this->getComoPropietario(self::POS, '/4821937065189999/')[0]);
        $this->assertSame(404, $this->getComoPropietario(self::GENEALOGIA, '/1048200/')[0]);
    }
}
