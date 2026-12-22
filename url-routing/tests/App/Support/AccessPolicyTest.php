<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\AccessPolicy;
use PHPUnit\Framework\Attributes\DataProvider;

/** AccessPolicy: qué token sirve, cómo se lee la credencial (Basic o Bearer) y a quién autoriza. */
final class AccessPolicyTest extends PruebaDeAccessPolicy
{

    /** @return array<string, array{?string, bool}> */
    public static function tokens(): array
    {
        return [
            'sin token' => [null, false],
            'vacío' => ['', false],
            'uno menos del mínimo' => [str_repeat('a', AccessPolicy::MIN_TOKEN_LENGTH - 1), false],
            'justo el mínimo' => [str_repeat('a', AccessPolicy::MIN_TOKEN_LENGTH), true],
            'largo' => [bin2hex(random_bytes(32)), true],
        ];
    }

    #[DataProvider('tokens')]
    public function testOnlyALongEnoughTokenIsUsable(?string $token, bool $esperado): void
    {
        $this->assertSame($esperado, AccessPolicy::tokenValido($token));
    }

    /** @return array<string, array{?string, ?string}> */
    public static function credenciales(): array
    {
        return [
            'basic con usuario' => [self::basic('ana', self::TOKEN), self::TOKEN],
            'basic sin usuario' => [self::basic('', self::TOKEN), self::TOKEN],
            'la clave puede tener dos puntos' => [self::basic('ana', 'a:b:c'), 'a:b:c'],
            'basic con clave vacía' => [self::basic('ana', ''), ''],
            'el esquema no distingue mayúsculas' => ['bAsIc ' . base64_encode('x:' . self::TOKEN), self::TOKEN],
            'bearer' => ['Bearer ' . self::TOKEN, self::TOKEN],
            'bearer en minúsculas' => ['bearer ' . self::TOKEN, self::TOKEN],
            'sin cabecera' => [null, null],
            'cabecera vacía' => ['', null],
            'basic sin dos puntos' => ['Basic ' . base64_encode('sinclave'), null],
            'basic con base64 inválido' => ['Basic %%%', null],
            'basic sin credencial' => ['Basic ', null],
            'bearer sin token' => ['Bearer ', null],
            'esquema desconocido' => ['Digest ' . self::TOKEN, null],
            'sin esquema' => [self::TOKEN, null],
        ];
    }

    #[DataProvider('credenciales')]
    public function testCredentialIsReadFromBasicOrBearer(?string $cabecera, ?string $esperada): void
    {
        $this->assertSame($esperada, AccessPolicy::credencial($cabecera));
    }

    public function testAuthorizesTheExactTokenOnly(): void
    {
        $this->assertTrue(AccessPolicy::autoriza(self::TOKEN, self::basic('ana', self::TOKEN)));
        $this->assertTrue(AccessPolicy::autoriza(self::TOKEN, 'Bearer ' . self::TOKEN));

        $this->assertFalse(AccessPolicy::autoriza(self::TOKEN, self::basic('ana', self::TOKEN . 'x')));
        $this->assertFalse(AccessPolicy::autoriza(self::TOKEN, self::basic('ana', substr(self::TOKEN, 1))));
        $this->assertFalse(AccessPolicy::autoriza(self::TOKEN, strtoupper(self::TOKEN)));
        $this->assertFalse(AccessPolicy::autoriza(self::TOKEN, null));
    }

    /** The user name carries no meaning: guessing it gets an attacker nowhere. */
    public function testTheUserNameIsIgnored(): void
    {
        $this->assertTrue(AccessPolicy::autoriza(self::TOKEN, self::basic('cualquiera', self::TOKEN)));
        $this->assertTrue(AccessPolicy::autoriza(self::TOKEN, self::basic('', self::TOKEN)));
    }

    /** Fail closed: matching credentials mean nothing when the configured token is unusable. */
    public function testNothingAuthorizesWithoutAUsableToken(): void
    {
        $this->assertFalse(AccessPolicy::autoriza(null, self::basic('ana', '')));
        $this->assertFalse(AccessPolicy::autoriza('', self::basic('ana', '')));
        $this->assertFalse(AccessPolicy::autoriza('corto', self::basic('ana', 'corto')));
        $this->assertFalse(AccessPolicy::autoriza('corto', 'Bearer corto'));
    }
}
