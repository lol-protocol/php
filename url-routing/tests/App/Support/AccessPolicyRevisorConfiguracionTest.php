<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\AccessPolicy;
use App\Support\Seguridad\AccessPolicy\Recuerdo;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDelRevisor;

/** How the reviewer's token is configured: it fails closed, it cannot equal the owner's, and only a possible reviewer is challenged. */
final class AccessPolicyRevisorConfiguracionTest extends PruebaDelRevisor
{
    /** @return array<string, array{?string, bool}> */
    public static function tokensDelRevisor(): array
    {
        return [
            'sin token' => [null, false],
            'vacío' => ['', false],
            'uno menos del mínimo' => [str_repeat('r', AccessPolicy::MIN_TOKEN_LENGTH - 1), false],
            'justo el mínimo' => [str_repeat('r', AccessPolicy::MIN_TOKEN_LENGTH), true],
            'largo' => [bin2hex(random_bytes(32)), true],
        ];
    }

    #[DataProvider('tokensDelRevisor')]
    public function testFallaCerradoCuandoElTokenNoSirve(?string $token, bool $sirve): void
    {
        $this->configurar(self::OWNER, $token);
        // Quien manda justo el valor que está en el .env solo entra si ese valor sirve como token.
        $_SERVER['HTTP_AUTHORIZATION'] = self::bearer($token ?? '');

        $this->assertSame($sirve, AccessPolicy::configuradoRevisor());
        $this->assertSame($sirve, AccessPolicy::esRevisor());
        $this->assertFalse(AccessPolicy::esPropietario());
    }

    public function testUnRevisorTokenIgualAlDelPropietarioCuentaComoNoPuesto(): void
    {
        $this->configurar(self::OWNER, self::OWNER);

        $this->assertFalse(AccessPolicy::configuradoRevisor(), 'un error del .env, no un segundo rol');
        $_SERVER['HTTP_AUTHORIZATION'] = self::bearer(self::OWNER);
        $this->assertTrue(AccessPolicy::esPropietario(), 'el secreto sigue siendo del propietario');
        // Una sesión de revisor abierta con ese mismo secreto no cuenta.
        unset($_SERVER['HTTP_AUTHORIZATION']);
        $_SESSION = ['revisor' => self::recuerdo(self::OWNER, time(), time(), Recuerdo::CLAVE_REVISOR)];
        $this->assertFalse(AccessPolicy::esRevisor());
    }

    /** @return array<string, array{?string, ?string, int}> owner, revisor, código esperado */
    public static function desafios(): array
    {
        return [
            'ninguno puesto' => [null, null, 404],
            'solo el propietario' => [self::OWNER, null, 401],
            'solo el revisor' => [null, self::REVISOR, 401],
            'los dos' => [self::OWNER, self::REVISOR, 401],
            'el del revisor es demasiado corto' => [null, 'corto', 404],
        ];
    }

    #[DataProvider('desafios')]
    public function testPedirCredencialesDelRevisorEsUn401SoloSiAlguienPodriaResponder(?string $owner, ?string $revisor, int $codigo): void
    {
        $this->configurar($owner, $revisor);

        $cuerpo = AccessPolicy::pedirCredencialesRevisor();

        $this->assertSame($codigo, http_response_code());
        foreach ([$owner, $revisor] as $secreto) {
            if ($secreto !== null) {
                $this->assertStringNotContainsString($secreto, $cuerpo, 'la respuesta no repite ningún secreto');
            }
        }
    }
}
