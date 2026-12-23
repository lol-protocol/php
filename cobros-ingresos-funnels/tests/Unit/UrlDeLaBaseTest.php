<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Nucleo\UrlDeLaBase;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** DATABASE_URL desarmada en las DB_*: una funcion pura, sin entorno ni archivo. */
final class UrlDeLaBaseTest extends TestCase
{
    private const URL = 'postgresql://app_x:clave%40con%2Fsimbolos@db.interna:6543/mi%20base';

    public function testDesarmaCadaDatoYDecodificaLoQueVaCodificado(): void
    {
        self::assertSame('db.interna', UrlDeLaBase::componente(self::URL, 'DB_HOST'));
        self::assertSame('6543', UrlDeLaBase::componente(self::URL, 'DB_PORT'));
        self::assertSame('app_x', UrlDeLaBase::componente(self::URL, 'DB_USER'));
        self::assertSame('clave@con/simbolos', UrlDeLaBase::componente(self::URL, 'DB_PASSWORD'));
        self::assertSame('mi base', UrlDeLaBase::componente(self::URL, 'DB_NAME'));
    }

    public function testAceptaElEsquemaPostgresYNoPidePuertoNiClave(): void
    {
        $url = 'postgres://solo_usuario@localhost/base';

        self::assertSame('localhost', UrlDeLaBase::componente($url, 'DB_HOST'));
        self::assertNull(UrlDeLaBase::componente($url, 'DB_PORT'), 'sin puerto en la URL: que mande el valor por defecto');
        self::assertNull(UrlDeLaBase::componente($url, 'DB_PASSWORD'));
    }

    public function testUnNombreQueNoEsDeLaBaseNoSeLee(): void
    {
        self::assertNull(UrlDeLaBase::componente(self::URL, 'APP_TIMEZONE'));
        self::assertNull(UrlDeLaBase::componente('basura sin forma', 'APP_ENV'), 'ni siquiera mira la URL');
    }

    /** @return array<string, array{string}> */
    public static function urlsInvalidas(): array
    {
        return [
            'otro motor' => ['mysql://u:CLAVE-SECRETA-123@h/b'],
            'sin host' => ['postgresql://u:CLAVE-SECRETA-123@/b'],
            'sin usuario' => ['postgresql://h/b'],
            'sin base' => ['postgresql://u:CLAVE-SECRETA-123@h'],
            'sin forma' => ['esto:no:es:una:url:CLAVE-SECRETA-123'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('urlsInvalidas')]
    public function testUnaUrlMalArmadaFallaSinRepetirLaClave(string $url): void
    {
        try {
            UrlDeLaBase::componente($url, 'DB_HOST');
            self::fail('la URL no es de PostgreSQL: tenia que fallar');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('DATABASE_URL no es una dirección de PostgreSQL válida', $e->getMessage());
            self::assertStringNotContainsString('CLAVE-SECRETA-123', $e->getMessage(), 'la URL lleva la clave: no se muestra');
        }
    }

    /** parse_url() deja los corchetes de una IPv6 y no decodifica la ruta de un socket: PDO no resolvia ninguna de las dos. */
    public function testElHostDeUnaIPv6VaSinCorchetesYElDeUnSocketDecodificado(): void
    {
        self::assertSame('::1', UrlDeLaBase::componente('postgresql://u:p@[::1]:5432/db', 'DB_HOST'));
        self::assertSame('5432', UrlDeLaBase::componente('postgresql://u:p@[::1]:5432/db', 'DB_PORT'));
        self::assertSame('/var/run/postgresql', UrlDeLaBase::componente('postgresql://u:p@%2Fvar%2Frun%2Fpostgresql/db', 'DB_HOST'));
    }
}
