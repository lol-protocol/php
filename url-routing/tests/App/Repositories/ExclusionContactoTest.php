<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ExclusionRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeExclusionRepository;

/** El correo de quien pide una exclusión: se guarda aparte, con su solicitud o nada, y se borra a su plazo. */
final class ExclusionContactoTest extends PruebaDeExclusionRepository
{
    private const DIA = 86400;

    #[DataProvider('drivers')]
    public function testSeGuardaConLaSolicitudOSiNoNadaSeGuarda(string $driver): void
    {
        $db = $this->sitio($driver);
        $repo = new ExclusionRepository($db);

        try {
            $repo->solicitar('s-mala', 1, 'persona', 'otro', 'x', self::T0, 'no-es-un-correo');
            $this->fail('un correo inválido se rechaza');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringNotContainsString('no-es-un-correo', $e->getMessage(), 'el mensaje no repite lo escrito');
        }
        $this->assertNull($repo->find('s-mala'));

        $this->assertTrue($repo->solicitarSiLibre('s-1', 1, 'persona', 'otro', 'x', self::T0, 'una@example.com'));
        $this->assertFalse($repo->solicitarSiLibre('s-2', 1, 'persona', 'otro', 'x', self::T0, 'otra@example.com'), 'ya hay una abierta');
        $repo->solicitar('s-3', 2, 'persona', 'otro', 'x', self::T0);

        $this->assertSame(['una@example.com', null, null], array_map($repo->contactoDe(...), ['s-1', 's-2', 's-3']));
        $this->assertSame(1, (int)$db->fetchValue('SELECT COUNT(*) FROM exclusion_contacto'));
    }

    #[DataProvider('drivers')]
    public function testSeBorraSegunLaDecisionYNoSegunUnaRevocacionPosterior(string $driver): void
    {
        $repo = new ExclusionRepository($this->sitio($driver));
        foreach (['pendiente', 'reciente', 'rechazada', 'revocada'] as $n => $id) {
            $repo->solicitar($id, $n + 1, 'persona', 'otro', 'x', self::T0, "{$id}@example.com");
        }
        $repo->verificar('reciente', 'Vista.', 'revisor', self::T0 + 300 * self::DIA);
        $repo->rechazar('rechazada', 'otra', 'revisor', self::T0 + self::DIA);
        $repo->verificar('revocada', 'Vista.', 'revisor', self::T0 + self::DIA);
        $repo->revocar('revocada', 'revisor', self::T0 + 390 * self::DIA);

        $this->assertSame(0, $repo->depurarContactos(12, self::T0 + 300 * self::DIA), 'antes del plazo no se borra ninguno');
        $this->assertSame(2, $repo->depurarContactos(12, self::T0 + 400 * self::DIA));
        $this->assertSame(
            ['pendiente@example.com', 'reciente@example.com', null, null],
            array_map($repo->contactoDe(...), ['pendiente', 'reciente', 'rechazada', 'revocada'])
        );
        $this->assertSame('revocada', $repo->find('revocada')['estado'], 'la solicitud y su historial se quedan');
        $this->assertCount(3, $repo->eventos('revocada'));
    }
}
