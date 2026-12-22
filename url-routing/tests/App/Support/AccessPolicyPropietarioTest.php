<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\AccessPolicy;
use App\Support\Nucleo\Config;

/** AccessPolicy: cómo se reconoce al propietario en el pedido, también tras un FastCGI que renombra la cabecera. */
final class AccessPolicyPropietarioTest extends PruebaDeAccessPolicy
{

    public function testNobodyIsTheOwnerByDefault(): void
    {
        $this->assertFalse(AccessPolicy::configurado());
        $this->assertFalse(AccessPolicy::esPropietario());

        $_SERVER['HTTP_AUTHORIZATION'] = self::basic('ana', '');
        $this->assertFalse(AccessPolicy::esPropietario(), 'an empty password must not match an unset token');
    }

    public function testTheOwnerIsRecognisedFromTheRequest(): void
    {
        putenv('OWNER_TOKEN=' . self::TOKEN);
        $this->assertTrue(AccessPolicy::configurado());
        $this->assertFalse(AccessPolicy::esPropietario(), 'no credentials sent');

        $_SERVER['HTTP_AUTHORIZATION'] = self::basic('ana', self::TOKEN);
        $this->assertTrue(AccessPolicy::esPropietario());

        $_SERVER['HTTP_AUTHORIZATION'] = self::basic('ana', 'otra-clave-0123456789ab');
        $this->assertFalse(AccessPolicy::esPropietario());
    }

    public function testTheHeaderIsAlsoFoundWhereAFastCgiSetupRenamesIt(): void
    {
        putenv('OWNER_TOKEN=' . self::TOKEN);

        $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] = 'Bearer ' . self::TOKEN;

        $this->assertTrue(AccessPolicy::esPropietario());
    }

    public function testTheParsedBasicPasswordIsAcceptedWhenThereIsNoRawHeader(): void
    {
        putenv('OWNER_TOKEN=' . self::TOKEN);

        $_SERVER['PHP_AUTH_PW'] = self::TOKEN;
        $this->assertTrue(AccessPolicy::esPropietario());

        $_SERVER['PHP_AUTH_PW'] = 'otra-clave-0123456789ab';
        $this->assertFalse(AccessPolicy::esPropietario());
    }

    public function testAWrongRawHeaderIsNotRescuedByTheParsedPassword(): void
    {
        putenv('OWNER_TOKEN=' . self::TOKEN);

        $_SERVER['HTTP_AUTHORIZATION'] = self::basic('ana', 'otra-clave-0123456789ab');
        $_SERVER['PHP_AUTH_PW'] = self::TOKEN;

        $this->assertFalse(AccessPolicy::esPropietario());
    }

    public function testTheTokenIsReadThroughConfigSoDotEnvWorksToo(): void
    {
        $envFile = sys_get_temp_dir() . '/access-policy-' . getmypid() . '.env';
        file_put_contents($envFile, 'OWNER_TOKEN="' . self::TOKEN . "\"\n");
        try {
            Config::load([], $envFile);
            $this->assertTrue(AccessPolicy::configurado());
        } finally {
            @unlink($envFile);
        }
    }
}
