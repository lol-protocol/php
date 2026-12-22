<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Datos\Database;
use App\Support\Datos\Migrator;

/** La página del propietario para decir quién vive: cerrada a los visitantes, y qué ve el propietario. */
final class PersonasVivasPropietarioTest extends PruebaDePersonasOcultas
{

    /** A new database has no user 1: the owner, who has the right token, must be told so instead of seeing a bare 404. */
    public function testTheOwnersAccountAreaSaysWhenTheFixedUserDoesNotExist(): void
    {
        $vacias = [];
        foreach (['genealogy' => 'DB_DSN_GENEALOGY', 'pos' => 'DB_DSN_POS'] as $sitio => $variable) {
            $archivo = self::$dir . "/vacia-{$sitio}.sqlite";
            @unlink($archivo);
            Migrator::forSite(new Database("sqlite:{$archivo}"), $sitio)->migrate();
            $vacias[$variable] = "sqlite:{$archivo}";
        }

        foreach ([self::GENEALOGIA, self::POS] as $host) {
            [$codigo, $body] = $this->get($host, '/0/', tokenConfigurado: self::TOKEN, autorizacion: self::basic(self::TOKEN), entorno: $vacias);

            $this->assertSame(404, $codigo, $host);
            $this->assertStringContainsString('No existe el usuario 1', $body, $host);
            $this->assertStringContainsString('DESPLIEGUE.md', $body, $host);

            // Whoever is not the owner is still asked for the credentials, and learns nothing of the database.
            [$codigo, $body] = $this->get($host, '/0/', tokenConfigurado: self::TOKEN, entorno: $vacias);
            $this->assertSame(401, $codigo, $host);
            $this->assertStringNotContainsString('usuario', $body, $host);
        }
    }

    public function testThePageToMarkWhoLivesIsClosedToVisitors(): void
    {
        $this->assertSame(404, $this->get(self::GENEALOGIA, self::PRIVACIDAD_CARLOS)[0], 'no OWNER_TOKEN: closed to everyone');

        [$codigo, $body] = $this->getConTokenConfigurado(self::GENEALOGIA, self::PRIVACIDAD_CARLOS);
        $this->assertSame(401, $codigo, 'the persona is public, so asking for credentials confirms nothing');
        $this->assertStringNotContainsString('Carlos', $body);

        $this->assertSame(401, $this->getConTokenConfigurado(self::GENEALOGIA, self::PRIVACIDAD_CARLOS, self::basic('otra-clave-cualquiera-0123'))[0]);
    }

    public function testAVisitorsPostCannotChangeTheFlag(): void
    {
        $codigo = $this->get(self::GENEALOGIA, self::PRIVACIDAD_CARLOS, 'POST', 'viva=no', tokenConfigurado: self::TOKEN)[0];

        $this->assertContains($codigo, [401, 403]);
        $this->assertNull($this->marcaVivaDeCarlos());
    }

    public function testTheOwnerSeesTheFormAndTheLinkToIt(): void
    {
        [$codigo, $body] = $this->getComoPropietario(self::GENEALOGIA, self::PRIVACIDAD_CARLOS);

        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('Carlos García Martínez', $body, 'the owner sees the real name');
        $this->assertStringContainsString('Sin marca: se decide por las fechas', $body);
        $this->assertStringContainsString('Solo «Persona viva»', $body, 'what a visitor gets');
        $this->assertMatchesRegularExpression('/name="csrf_token" value="[0-9a-f]{64}"/', $body);
        foreach (['si', 'no', 'deducir'] as $valor) {
            $this->assertStringContainsString('name="viva" value="' . $valor . '"', $body);
        }
        $this->assertStringContainsString('name="viva" value="deducir" checked', $body);

        $this->assertStringContainsString('/6128473108/5/', $this->getComoPropietario(self::GENEALOGIA, self::CARLOS)[1], 'the persona page links to it');
        $this->assertStringNotContainsString('/6128473108/5/', $this->get(self::GENEALOGIA, self::CARLOS)[1], 'a visitor is not shown the link');
    }

    /** For a visitor /{id}/2/ answers 401, so the tab that leads there is only shown to the owner. */
    public function testOnlyTheOwnerIsOfferedTheEditTabOfACollection(): void
    {
        foreach (['/1048293/', '/1048293/1/'] as $uri) {
            [$codigo, $visitante] = $this->get(self::GENEALOGIA, $uri);
            $this->assertSame(200, $codigo, $uri);
            $this->assertStringContainsString('/1048293/1/', $visitante, "{$uri}: the tree tab is there for everyone");
            $this->assertStringNotContainsString('/1048293/2/', $visitante, "{$uri}: a visitor is not offered a page that refuses them");

            $this->assertStringContainsString('/1048293/2/', $this->getComoPropietario(self::GENEALOGIA, $uri)[1], "{$uri}: the owner is");
        }
    }
}
