<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Privacidad;
use App\Support\Seguridad\AccessPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDelRevisor;

/**
 * The reviewer of exclusions (REVISOR_TOKEN): a second role that is NOT the owner. It proves who it is the same way
 * (Basic or Bearer), fails closed the same way, and never opens what is the owner's alone.
 */
final class AccessPolicyRevisorTest extends PruebaDelRevisor
{
    /** @return array<string, array{callable(string): string}> */
    public static function formas(): array
    {
        return ['Basic' => [self::basic(...)], 'Bearer' => [self::bearer(...)]];
    }

    /** @param callable(string): string $cabecera */
    #[DataProvider('formas')]
    public function testElRevisorEntraConSuTokenYNoEsElPropietario(callable $cabecera): void
    {
        $this->configurar(self::OWNER, self::REVISOR);
        $_SERVER['HTTP_AUTHORIZATION'] = $cabecera(self::REVISOR);

        $this->assertTrue(AccessPolicy::esRevisor());
        $this->assertFalse(AccessPolicy::esPropietario(), 'el revisor no es el propietario');
        $this->assertEquals(Privacidad::publica(), Privacidad::paraSolicitud(), 've lo que ve un visitante');
    }

    /** @param callable(string): string $cabecera */
    #[DataProvider('formas')]
    public function testElPropietarioTambienPuedeActuarComoRevisor(callable $cabecera): void
    {
        $this->configurar(self::OWNER, self::REVISOR);
        $_SERVER['HTTP_AUTHORIZATION'] = $cabecera(self::OWNER);

        $this->assertTrue(AccessPolicy::esPropietario());
        $this->assertTrue(AccessPolicy::esRevisor());
    }

    public function testElPropietarioPuedeActuarComoRevisorAunqueNoHayaRevisor(): void
    {
        $this->configurar(self::OWNER, null);
        $_SERVER['HTTP_AUTHORIZATION'] = self::bearer(self::OWNER);

        $this->assertTrue(AccessPolicy::esRevisor());
        $this->assertFalse(AccessPolicy::configuradoRevisor());
    }

    public function testSinCredencialesOConUnaMalaNadieEsRevisor(): void
    {
        $this->configurar(self::OWNER, self::REVISOR);
        $this->assertFalse(AccessPolicy::esRevisor());

        foreach ([self::bearer('otra-clave-0123456789abcd'), self::basic(''), 'Digest abc', self::bearer(substr(self::REVISOR, 0, -1))] as $cabecera) {
            $_SERVER['HTTP_AUTHORIZATION'] = $cabecera;
            $this->assertFalse(AccessPolicy::esRevisor(), $cabecera);
            $this->assertFalse(AccessPolicy::esPropietario(), $cabecera);
        }
    }

    public function testElTokenDelRevisorNoAbreLoDelPropietarioEnNingunaForma(): void
    {
        $this->configurar(self::OWNER, self::REVISOR);

        foreach ([self::bearer(self::REVISOR), self::basic(self::REVISOR)] as $cabecera) {
            $_SERVER['HTTP_AUTHORIZATION'] = $cabecera;
            $this->assertFalse(AccessPolicy::esPropietario());
            $this->assertSame(404, $this->codigo(AccessPolicy::ocultar()));
        }
        // Tampoco con el PHP_AUTH_PW que algunos servidores dan ya decodificado.
        unset($_SERVER['HTTP_AUTHORIZATION']);
        $_SERVER['PHP_AUTH_PW'] = self::REVISOR;
        $this->assertFalse(AccessPolicy::esPropietario());
        $this->assertTrue(AccessPolicy::esRevisor());
    }
}
