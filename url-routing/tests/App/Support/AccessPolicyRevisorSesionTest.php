<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\AccessPolicy;
use App\Support\Seguridad\AccessPolicy\Recuerdo;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDelRevisor;

/** The reviewer's session: it remembers them without making them owner, expires like the owner's, and dies with the token. */
final class AccessPolicyRevisorSesionTest extends PruebaDelRevisor
{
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
}
