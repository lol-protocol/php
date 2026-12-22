<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Seguridad\AccessPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeSitio;

/** El acceso del propietario: sin token o con uno malo, lo privado se ve como lo que no existe. */
final class AccesoDelPropietarioTest extends PruebaDeSitio
{

    /**
     * What only the owner may see: [host, uri, a string that must never reach anyone
     * else, the status an anonymous visitor gets when a token IS configured]. Private
     * data answers 404 so it can't be told from a missing id; the account area and the
     * edit page of a public tree answer 401 so the owner can log in from there.
     *
     * @return array<string, array{string, string, string, int}>
     */
    public static function privadas(): array
    {
        return [
            'coleccion privada' => [self::GENEALOGIA, '/1048294/', 'Borrador de Luis', 404],
            'coleccion privada, arbol' => [self::GENEALOGIA, '/1048294/1/', 'Borrador de Luis', 404],
            'coleccion privada, editar' => [self::GENEALOGIA, '/1048294/2/', 'Borrador de Luis', 404],
            'coleccion privada, GEDCOM' => [self::GENEALOGIA, '/1048294/3/', ' INDI', 404],
            'coleccion publica, editar' => [self::GENEALOGIA, '/1048293/2/', 'Visibilidad', 401],
            'cuenta' => [self::GENEALOGIA, '/0/', 'ana@example.com', 401],
            'cuenta, colecciones' => [self::GENEALOGIA, '/0/1/', 'Familia García', 401],
            'cuenta, aportes' => [self::GENEALOGIA, '/0/2/', 'José García Álvarez', 401],
            'cuenta pos' => [self::POS, '/0/', 'ana@example.com', 401],
            'cuenta pos, perfil' => [self::POS, '/0/1/', 'ana@example.com', 401],
            'cuenta pos, ordenes' => [self::POS, '/0/2/', '4821937065182734', 401],
            'cuenta pos, deseos' => [self::POS, '/0/3/', 'Ana Demo', 401],
            'cuenta pos, direcciones' => [self::POS, '/0/4/', 'Av. Juárez 100', 401],
            'cuenta pos, preferencias' => [self::POS, '/0/5/', 'Ana Demo', 401],
            'pedido' => [self::POS, '/4821937065182734/', '647.00', 404],
            'pedido, factura' => [self::POS, '/4821937065182734/1/', '647.00', 404],
            'pedido, seguimiento' => [self::POS, '/4821937065182734/2/', 'MX123456789', 404],
            'pedido, devolucion' => [self::POS, '/4821937065182734/3/', '647.00', 404],
            'pedido de otra persona' => [self::POS, '/7305918264731590/', 'Calle Uría 5', 404],
        ];
    }

    /** Fail closed: with no OWNER_TOKEN configured, nothing private is served to anyone. */
    #[DataProvider('privadas')]
    public function testPrivatePagesAreHiddenWhenNoOwnerTokenIsConfigured(string $host, string $uri, string $leak, int $conToken): void
    {
        [$codigo, $body] = $this->get($host, $uri);

        $this->assertSame(404, $codigo, "{$uri} must not exist for an anonymous visitor");
        $this->assertStringNotContainsString($leak, $body);
    }

    /** Even the right credentials open nothing when the server has no (usable) token to compare against. */
    public function testCredentialsAreUselessWithoutAConfiguredToken(): void
    {
        $this->assertSame(404, $this->get(self::GENEALOGIA, '/0/', autorizacion: self::basic(self::TOKEN))[0]);
        $this->assertSame(404, $this->get(self::GENEALOGIA, '/0/', autorizacion: self::basic(''))[0]);
    }

    /** A token shorter than AccessPolicy::MIN_TOKEN_LENGTH counts as not set, even when it matches. */
    public function testAShortTokenIsTreatedAsNotConfigured(): void
    {
        [$codigo, $body] = $this->get(self::GENEALOGIA, '/0/', tokenConfigurado: 'corto', autorizacion: self::basic('corto'));

        $this->assertSame(404, $codigo);
        $this->assertStringNotContainsString('ana@example.com', $body);
    }

    /** With a token configured, an anonymous visitor still sees nothing: a 404 that hides it, or a 401 asking to log in. */
    #[DataProvider('privadas')]
    public function testAnonymousVisitorsAreRefusedEvenWhenATokenIsConfigured(string $host, string $uri, string $leak, int $esperado): void
    {
        [$codigo, $body] = $this->getConTokenConfigurado($host, $uri);

        $this->assertSame($esperado, $codigo, $uri);
        $this->assertStringNotContainsString($leak, $body);
    }

    /** A hidden tree must be indistinguishable from an id that does not exist: that is what hiding it means. */
    public function testAPrivateTreeLooksExactlyLikeAMissingOne(): void
    {
        [$codigoOculta, $oculta] = $this->getConTokenConfigurado(self::GENEALOGIA, '/1048294/');
        [$codigoAusente, $ausente] = $this->getConTokenConfigurado(self::GENEALOGIA, '/1048200/');

        $this->assertSame(404, $codigoOculta);
        $this->assertSame($codigoAusente, $codigoOculta);
        $this->assertSame($ausente, $oculta);

        [, $pedidoAjeno] = $this->getConTokenConfigurado(self::POS, '/7305918264731590/');
        [, $pedidoAusente] = $this->getConTokenConfigurado(self::POS, '/4821937065189999/');
        $this->assertSame($pedidoAusente, $pedidoAjeno);
    }

    /** @return array<string, array{?string}> */
    public static function credencialesIncorrectas(): array
    {
        return [
            'clave equivocada' => [self::basic('otra-clave-0123456789abcdef')],
            'prefijo de la clave' => [self::basic(substr(self::TOKEN, 0, -1))],
            'clave con un caracter de mas' => [self::basic(self::TOKEN . 'x')],
            'clave vacia' => [self::basic('')],
            'solo el usuario, sin dos puntos' => ['Basic ' . base64_encode('propietario')],
            'base64 invalido' => ['Basic %%%no-es-base64%%%'],
            'esquema desconocido' => ['Digest ' . self::TOKEN],
            'bearer equivocado' => ['Bearer otra-clave-0123456789abcdef'],
            'el token sin esquema' => [self::TOKEN],
        ];
    }

    #[DataProvider('credencialesIncorrectas')]
    public function testWrongCredentialsAreRejected(string $autorizacion): void
    {
        [$codigo, $body] = $this->getConTokenConfigurado(self::GENEALOGIA, '/0/', $autorizacion);

        $this->assertSame(401, $codigo);
        $this->assertStringNotContainsString('ana@example.com', $body);
    }
}
