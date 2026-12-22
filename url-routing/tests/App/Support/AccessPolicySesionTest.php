<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\AccessPolicy;
use PHPUnit\Framework\Attributes\DataProvider;

/** AccessPolicy: la sesión del propietario vale mientras esté activa, vence y no sirve con otro token ni sin token. */
final class AccessPolicySesionTest extends PruebaDeAccessPolicy
{

    /** @return array{marca: string, inicio: int, ultima: int} */
    private static function recuerdo(int $inicio, int $ultima, ?string $token = self::TOKEN): array
    {
        return ['marca' => AccessPolicy::marcaDeSesion((string)$token), 'inicio' => $inicio, 'ultima' => $ultima];
    }

    public function testASessionOfTheOwnerIsValidWhileActive(): void
    {
        $ahora = 1_000_000;

        $this->assertTrue(AccessPolicy::sesionValida(['propietario' => self::recuerdo($ahora - 60, $ahora - 10)], self::TOKEN, $ahora));
    }

    public function testASessionExpiresAfterTooLongWithoutRequests(): void
    {
        $ahora = 1_000_000;
        $inicio = $ahora - AccessPolicy::INACTIVIDAD_MAXIMA - 100;

        $this->assertTrue(AccessPolicy::sesionValida(['propietario' => self::recuerdo($inicio, $ahora - AccessPolicy::INACTIVIDAD_MAXIMA)], self::TOKEN, $ahora));
        $this->assertFalse(AccessPolicy::sesionValida(['propietario' => self::recuerdo($inicio, $ahora - AccessPolicy::INACTIVIDAD_MAXIMA - 1)], self::TOKEN, $ahora));
    }

    public function testASessionExpiresAfterTheMaximumDurationEvenIfActive(): void
    {
        $ahora = 1_000_000;

        $this->assertFalse(AccessPolicy::sesionValida(['propietario' => self::recuerdo($ahora - AccessPolicy::DURACION_MAXIMA - 1, $ahora - 5)], self::TOKEN, $ahora));
    }

    public function testASessionOpenedWithAnotherTokenIsNotValid(): void
    {
        $ahora = 1_000_000;

        $this->assertFalse(AccessPolicy::sesionValida(
            ['propietario' => self::recuerdo($ahora - 60, $ahora - 10, 'token-anterior-0123456789')],
            self::TOKEN,
            $ahora
        ));
    }

    /** @return array<string, array{array}> */
    public static function sesionesMalformadas(): array
    {
        $bien = ['marca' => 'x', 'inicio' => 1, 'ultima' => 1];

        return [
            'vacía' => [[]],
            'sin la clave' => [['otra' => $bien]],
            'no es un arreglo' => [['propietario' => true]],
            'sin marca' => [['propietario' => ['inicio' => 1, 'ultima' => 1]]],
            'marca que no es texto' => [['propietario' => ['marca' => 1, 'inicio' => 1, 'ultima' => 1]]],
            'fechas como texto' => [['propietario' => ['marca' => 'x', 'inicio' => '1', 'ultima' => '1']]],
        ];
    }

    #[DataProvider('sesionesMalformadas')]
    public function testMalformedSessionsAreNeverTheOwner(array $sesion): void
    {
        $this->assertFalse(AccessPolicy::sesionValida($sesion, self::TOKEN, 1));
    }

    public function testASessionIsUselessWithoutAUsableToken(): void
    {
        $ahora = 1_000_000;

        $this->assertFalse(AccessPolicy::sesionValida(['propietario' => self::recuerdo($ahora, $ahora, 'corto')], 'corto', $ahora));
        $this->assertFalse(AccessPolicy::sesionValida(['propietario' => self::recuerdo($ahora, $ahora)], null, $ahora));
    }

    public function testTheOwnerIsRecognisedFromAValidSessionToo(): void
    {
        putenv('OWNER_TOKEN=' . self::TOKEN);
        $_SESSION = ['propietario' => self::recuerdo(time() - 60, time() - 10)];

        try {
            $this->assertTrue(AccessPolicy::esPropietario());
        } finally {
            $_SESSION = [];
        }
    }
}
