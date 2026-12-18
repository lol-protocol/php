<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Privacidad;
use App\Support\Seguridad\AccessPolicy;
use App\Support\Seguridad\AccessPolicy\Recuerdo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The reviewer of exclusions (REVISOR_TOKEN): a second role that is NOT the owner. It proves who it is the same way
 * (Basic or Bearer, or a session it opened), fails closed the same way, and never opens what is the owner's alone.
 */
class AccessPolicyRevisorTest extends TestCase
{
    private const OWNER = 'token-del-propietario-0123456789';
    private const REVISOR = 'token-del-revisor-0123456789ab';

    protected function setUp(): void
    {
        $this->limpiar();
    }

    protected function tearDown(): void
    {
        $this->limpiar();
    }

    private function limpiar(): void
    {
        putenv('OWNER_TOKEN');
        putenv('REVISOR_TOKEN');
        unset($_SERVER['HTTP_AUTHORIZATION'], $_SERVER['REDIRECT_HTTP_AUTHORIZATION'], $_SERVER['PHP_AUTH_PW'], $_SESSION);
        http_response_code(200);
    }

    private function configurar(?string $owner, ?string $revisor): void
    {
        $owner === null ? putenv('OWNER_TOKEN') : putenv('OWNER_TOKEN=' . $owner);
        $revisor === null ? putenv('REVISOR_TOKEN') : putenv('REVISOR_TOKEN=' . $revisor);
    }

    private static function basic(string $clave): string
    {
        return 'Basic ' . base64_encode("cualquiera:{$clave}");
    }

    private static function bearer(string $clave): string
    {
        return "Bearer {$clave}";
    }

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

    private function codigo(string $cuerpo): int
    {
        $this->assertNotSame('', $cuerpo);

        return (int)http_response_code();
    }

    /** @return array{marca: string, inicio: int, ultima: int} */
    private static function recuerdo(string $token, int $inicio, int $ultima, string $clave = 'propietario'): array
    {
        return ['marca' => Recuerdo::marca($token, $clave), 'inicio' => $inicio, 'ultima' => $ultima];
    }

    public function testLaSesionDelRevisorLoRecuerdaYNoLoVuelvePropietario(): void
    {
        $this->configurar(self::OWNER, self::REVISOR);
        $ahora = time();
        $_SESSION = ['revisor' => self::recuerdo(self::REVISOR, $ahora - 60, $ahora - 10, Recuerdo::CLAVE_REVISOR)];

        $this->assertTrue(AccessPolicy::esRevisor());
        $this->assertFalse(AccessPolicy::esPropietario());
    }

    /** @return array<string, array{int, int}> inicio y última, en segundos antes de ahora */
    public static function sesionesVencidas(): array
    {
        return [
            'una hora sin actividad' => [100, AccessPolicy::INACTIVIDAD_MAXIMA + 1],
            'doce horas desde que empezó' => [AccessPolicy::DURACION_MAXIMA + 1, 5],
        ];
    }

    #[DataProvider('sesionesVencidas')]
    public function testLaSesionDelRevisorCaducaComoLaDelPropietario(int $hace, int $sinActividad): void
    {
        $this->configurar(self::OWNER, self::REVISOR);
        $ahora = time();
        $_SESSION = ['revisor' => self::recuerdo(self::REVISOR, $ahora - $hace, $ahora - $sinActividad, Recuerdo::CLAVE_REVISOR)];

        $this->assertFalse(AccessPolicy::esRevisor());
    }

    public function testCambiarElTokenDelRevisorCierraSusSesiones(): void
    {
        $ahora = time();
        $_SESSION = ['revisor' => self::recuerdo(self::REVISOR, $ahora, $ahora, Recuerdo::CLAVE_REVISOR)];

        $this->configurar(self::OWNER, self::REVISOR);
        $this->assertTrue(AccessPolicy::esRevisor());

        $this->configurar(self::OWNER, 'otro-token-del-revisor-0123456789');
        $this->assertFalse(AccessPolicy::esRevisor());
    }

    public function testUnaSesionDeUnRolNoValeParaElOtro(): void
    {
        $ahora = time();
        $this->configurar(self::OWNER, self::REVISOR);

        // Con la marca del propietario guardada en la clave del revisor, y al revés: ni una ni otra.
        $_SESSION = ['revisor' => self::recuerdo(self::OWNER, $ahora, $ahora)];
        $this->assertFalse(AccessPolicy::esRevisor());
        $_SESSION = ['propietario' => self::recuerdo(self::REVISOR, $ahora, $ahora, Recuerdo::CLAVE_REVISOR)];
        $this->assertFalse(AccessPolicy::esRevisor());
        $this->assertFalse(AccessPolicy::esPropietario());
        // Aunque se copie la marca del revisor a la clave del propietario, no sirve: sale de OTRO token.
        $_SESSION = ['propietario' => self::recuerdo(self::REVISOR, $ahora, $ahora)];
        $this->assertFalse(AccessPolicy::esPropietario());
        // La sesión del propietario, por su parte, hace de revisor porque el propietario lo es.
        $_SESSION = ['propietario' => self::recuerdo(self::OWNER, $ahora, $ahora)];
        $this->assertTrue(AccessPolicy::esRevisor());
    }

    public function testLasMarcasDeLosDosRolesSonDistintasAunqueElTokenFueraElMismo(): void
    {
        $this->assertNotSame(Recuerdo::marca(self::OWNER), Recuerdo::marca(self::OWNER, Recuerdo::CLAVE_REVISOR));
        $this->assertSame(AccessPolicy::marcaDeSesion(self::OWNER), Recuerdo::marca(self::OWNER), 'la del propietario no cambió');
    }

    public function testRenovarSinSesionActivaNoHaceNada(): void
    {
        $this->configurar(self::OWNER, self::REVISOR);

        $this->assertFalse(AccessPolicy::renovarRevisor());
        $this->assertFalse(AccessPolicy::renovar());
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
