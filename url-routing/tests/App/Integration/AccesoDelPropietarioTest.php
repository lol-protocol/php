<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Seguridad\AccessPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeSitio;

/**
 * Quién ve las páginas privadas: sin token, con token, con sesión; y cuánto dura la sesión del propietario.
 * Extremo a extremo, como PagesTest: ver PruebaDeSitio.
 */
class AccesoDelPropietarioTest extends PruebaDeSitio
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

    /** @return array<string, array{string, string, string}> [host, uri, text only the owner sees] */
    public static function paraElPropietario(): array
    {
        return [
            'coleccion privada' => [self::GENEALOGIA, '/1048294/', 'Borrador de Luis'],
            'coleccion privada, GEDCOM' => [self::GENEALOGIA, '/1048294/3/', ' INDI'],
            'coleccion publica, editar' => [self::GENEALOGIA, '/1048293/2/', 'Visibilidad'],
            'cuenta' => [self::GENEALOGIA, '/0/', 'ana@example.com'],
            'cuenta, colecciones' => [self::GENEALOGIA, '/0/1/', 'Familia García'],
            'cuenta pos' => [self::POS, '/0/', 'Ana Demo'],
            'cuenta pos, direcciones' => [self::POS, '/0/4/', 'Av. Juárez 100'],
            'pedido' => [self::POS, '/4821937065182734/', '$647.00 MXN'],
            'pedido, seguimiento' => [self::POS, '/4821937065182734/2/', 'MX123456789'],
        ];
    }

    #[DataProvider('paraElPropietario')]
    public function testTheOwnerSeesPrivatePages(string $host, string $uri, string $esperado): void
    {
        [$codigo, $body] = $this->getComoPropietario($host, $uri);

        $this->assertSame(200, $codigo, $uri);
        $this->assertStringContainsString($esperado, $body);
    }

    public function testTheOwnerCanAlsoUseABearerToken(): void
    {
        [$codigo, $body] = $this->getConTokenConfigurado(self::GENEALOGIA, '/1048294/', 'Bearer ' . self::TOKEN);

        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('Borrador de Luis', $body);
    }

    /** Logging in at /0/ opens a session, so the owner can then browse private pages with no header at all. */
    public function testTheOwnerStaysLoggedInThroughTheSession(): void
    {
        [$codigo, , $sid] = $this->get(self::GENEALOGIA, '/0/', tokenConfigurado: self::TOKEN, autorizacion: self::basic(self::TOKEN));
        $this->assertSame(200, $codigo);
        $this->assertNotSame('', $sid);

        $privadas = ['/1048294/' => 'Borrador de Luis', '/1048294/3/' => ' INDI', '/1048293/2/' => 'Visibilidad', '/0/1/' => 'Familia García'];
        foreach ($privadas as $uri => $esperado) {
            [$codigo, $body] = $this->get(self::GENEALOGIA, $uri, sessionId: $sid, tokenConfigurado: self::TOKEN);
            $this->assertSame(200, $codigo, "{$uri} with only the session");
            $this->assertStringContainsString($esperado, $body);
        }

        // The session is the owner's, not the visitor's: another visitor without it still sees nothing.
        $this->assertSame(404, $this->getConTokenConfigurado(self::GENEALOGIA, '/1048294/')[0]);
    }

    public function testThePosOwnerSessionOpensOrdersToo(): void
    {
        [, , $sid] = $this->get(self::POS, '/0/', tokenConfigurado: self::TOKEN, autorizacion: self::basic(self::TOKEN));

        [$codigo, $body] = $this->get(self::POS, '/4821937065182734/', sessionId: $sid, tokenConfigurado: self::TOKEN);

        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('$647.00 MXN', $body);
    }

    /** The file PHP's default session handler keeps a session in: the request processes and this one share it. */
    private static function archivoDeSesion(string $sid): string
    {
        return rtrim(session_save_path() ?: sys_get_temp_dir(), '/') . '/sess_' . $sid;
    }

    /** The owner's "last activity" a session holds, read straight from its file. */
    private static function ultimaActividad(string $sid): int
    {
        $contenido = (string)file_get_contents(self::archivoDeSesion($sid));
        self::assertSame(1, preg_match('/s:6:"ultima";i:(\d+);/', $contenido, $m), 'the session holds no owner activity: ' . $contenido);

        return (int)$m[1];
    }

    /** Makes a session look $segundos older, as if that long had passed without a request. */
    private static function envejecerSesion(string $sid, int $segundos): void
    {
        $archivo = self::archivoDeSesion($sid);
        $nuevo = preg_replace_callback(
            '/(s:6:"ultima";i:)(\d+)(;)/',
            static fn(array $m): string => $m[1] . ((int)$m[2] - $segundos) . $m[3],
            (string)file_get_contents($archivo),
            1,
            $cambios
        );
        self::assertSame(1, $cambios);
        file_put_contents($archivo, $nuevo);
    }

    /**
     * Browsing only public pages is activity: the hour without activity runs from the last request, not
     * from the last private page. Before, an owner who kept reading public pages for an hour was a
     * visitor again without a word, and the living people came back masked.
     */
    public function testPublicPagesKeepTheOwnersSessionAlive(): void
    {
        [, , $sid] = $this->get(self::GENEALOGIA, '/0/', tokenConfigurado: self::TOKEN, autorizacion: self::basic(self::TOKEN));
        self::envejecerSesion($sid, 1800);
        $this->assertLessThan(time() - 1700, self::ultimaActividad($sid), 'the session looks half an hour old');

        [$codigo] = $this->get(self::GENEALOGIA, '/b/10/', sessionId: $sid, tokenConfigurado: self::TOKEN);

        $this->assertSame(200, $codigo);
        $this->assertGreaterThanOrEqual(time() - 10, self::ultimaActividad($sid), 'a public page the owner opened counts as activity');
        $this->assertSame(200, $this->get(self::GENEALOGIA, '/1048294/', sessionId: $sid, tokenConfigurado: self::TOKEN)[0], 'and it is still the owner');
    }

    /** Renewing is not reviving: a session that already ran out of its hour stays out, whatever page is opened. */
    public function testAPublicPageDoesNotReviveAnExpiredOwnerSession(): void
    {
        [, , $sid] = $this->get(self::GENEALOGIA, '/0/', tokenConfigurado: self::TOKEN, autorizacion: self::basic(self::TOKEN));
        self::envejecerSesion($sid, AccessPolicy::INACTIVIDAD_MAXIMA + 60);

        $this->get(self::GENEALOGIA, '/b/10/', sessionId: $sid, tokenConfigurado: self::TOKEN);

        $this->assertSame(404, $this->get(self::GENEALOGIA, '/1048294/', sessionId: $sid, tokenConfigurado: self::TOKEN)[0]);
    }

    /** Only the account area and the private pages open the owner's session; credentials on a public page do not leave one behind. */
    public function testAPublicPageDoesNotOpenAnOwnerSession(): void
    {
        [$codigo, , $sid] = $this->get(self::GENEALOGIA, '/b/10/', tokenConfigurado: self::TOKEN, autorizacion: self::basic(self::TOKEN));

        $this->assertSame(200, $codigo);
        $this->assertStringNotContainsString('propietario|', (string)file_get_contents(self::archivoDeSesion($sid)));
        $this->assertSame(404, $this->get(self::GENEALOGIA, '/1048294/', sessionId: $sid, tokenConfigurado: self::TOKEN)[0], 'the session alone opens nothing');
    }

    /** The session remembers a token, not a boolean: rotating OWNER_TOKEN must end sessions opened with the old one. */
    public function testRotatingTheTokenEndsOldSessions(): void
    {
        [, , $sid] = $this->get(self::GENEALOGIA, '/0/', tokenConfigurado: self::TOKEN, autorizacion: self::basic(self::TOKEN));
        $this->assertSame(200, $this->get(self::GENEALOGIA, '/1048294/', sessionId: $sid, tokenConfigurado: self::TOKEN)[0]);

        [$codigo, $body] = $this->get(self::GENEALOGIA, '/1048294/', sessionId: $sid, tokenConfigurado: 'otro-token-0123456789-xyz');

        $this->assertSame(404, $codigo);
        $this->assertStringNotContainsString('Borrador de Luis', $body);
    }

    /** Removing OWNER_TOKEN altogether closes everything again, sessions included. */
    public function testRemovingTheTokenEndsOldSessions(): void
    {
        [, , $sid] = $this->get(self::GENEALOGIA, '/0/', tokenConfigurado: self::TOKEN, autorizacion: self::basic(self::TOKEN));

        $this->assertSame(404, $this->get(self::GENEALOGIA, '/1048294/', sessionId: $sid)[0]);
    }

    /** Failed logins must leave no trace in the session that a later request could mistake for the owner. */
    public function testAFailedLoginDoesNotOpenASession(): void
    {
        [$codigo, , $sid] = $this->get(self::GENEALOGIA, '/0/', tokenConfigurado: self::TOKEN, autorizacion: self::basic('mala-clave-0123456789ab'));
        $this->assertSame(401, $codigo);

        $this->assertSame(404, $this->get(self::GENEALOGIA, '/1048294/', sessionId: $sid, tokenConfigurado: self::TOKEN)[0]);
    }

    public function testAMadeUpSessionIdIsNotTheOwner(): void
    {
        $this->assertSame(404, $this->get(self::GENEALOGIA, '/1048294/', sessionId: 'abcdef0123456789abcdef0123456789', tokenConfigurado: self::TOKEN)[0]);
    }

    /** The password may contain colons: only the first one separates the user name. */
    public function testATokenWithColonsWorksThroughBasicAuth(): void
    {
        $token = 'con:dos:puntos-0123456789';

        [$codigo] = $this->get(self::GENEALOGIA, '/0/', tokenConfigurado: $token, autorizacion: 'Basic ' . base64_encode("yo:{$token}"));

        $this->assertSame(200, $codigo);
    }

    public function testPublicPagesNeverNeedCredentials(): void
    {
        foreach (['/1048293/', '/1048293/1/', '/1048293/3/', '/6128473105/', '/mx/jal/'] as $uri) {
            $this->assertSame(200, $this->get(self::GENEALOGIA, $uri)[0], "{$uri} without a token");
            $this->assertSame(200, $this->getConTokenConfigurado(self::GENEALOGIA, $uri)[0], "{$uri} with a token configured");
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
