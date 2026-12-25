<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;

/** Privacidad: oculto es vivo, privado, retirado o excluido; las dos máscaras, las colecciones privadas y la vista del pedido. */
final class PrivacidadOcultosTest extends PruebaDePrivacidadSql
{

    public function testHiddenMeansAliveOrRecentlyDeadOrUndatedOrPrivateOrWithdrawnOrExcluded(): void
    {
        $visita = Privacidad::publica(new \DateTimeImmutable('2026-10-09'));
        $sql = $visita->sqlOculta('x');

        $this->assertSame('(' . $visita->sqlViva('x') . ' OR ' . $visita->sqlReciente('x') . ' OR ' . $visita->sqlSinFechas('x') . ' OR ' . $visita->sqlPrivada('x') . ' OR ' . Privacidad::sqlRetirada('x') . ' OR ' . Privacidad::sqlExcluida('x') . ')', $sql);
        $this->assertStringContainsString("rr.tipo = 'persona' AND rr.recurso_id = x.id AND rr.estado IN ('oculto', 'retirado')", Privacidad::sqlRetirada('x'));
    }

    public function testTheVisitorsPersonasNameTheTwoKindsOfMaskApart(): void
    {
        $sql = Privacidad::publica(new \DateTimeImmutable('2026-10-09'))->personas();

        $this->assertSame('Persona viva', Privacidad::NOMBRE_OCULTO);
        $this->assertSame('Persona privada', Privacidad::NOMBRE_PRIVADO);
        $this->assertStringContainsString("'" . Privacidad::NOMBRE_OCULTO . "'", $sql);
        $this->assertStringContainsString("'" . Privacidad::NOMBRE_PRIVADO . "'", $sql);
        $this->assertStringContainsString('x.viva_presunta OR x.reciente OR x.sin_fechas OR x.privada OR x.retirada OR x.excluida', $sql);
    }

    /** Events and records are filtered by the same notion of hidden, not by "alive" alone. */
    public function testEventsAndRecordsAreHiddenByPrivatePeopleToo(): void
    {
        $visita = Privacidad::publica();

        $this->assertStringContainsString('coleccion_personas', $visita->sucesos());
        $this->assertStringContainsString('coleccion_personas', $visita->registros());
    }

    /** The owner's SQL never mentions collections: nothing is hidden from her. */
    public function testTheOwnersSqlIsUnchangedByPrivateCollections(): void
    {
        $dueno = Privacidad::propietario();

        $this->assertStringNotContainsString('coleccion_personas', $dueno->personas());
        $this->assertSame('sucesos', $dueno->sucesos());
        $this->assertSame('registros', $dueno->registros());
    }

    #[DataProvider('aliasInvalidos')]
    public function testThePrivateAndHiddenExpressionsRejectInvalidAliasesToo(string $alias): void
    {
        foreach (['sqlPrivada', 'sqlOculta'] as $metodo) {
            try {
                Privacidad::publica()->$metodo($alias);
                $this->fail("{$metodo}('{$alias}') should be rejected");
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testTheRequestsViewFollowsWhoAsks(): void
    {
        $this->assertTrue(Privacidad::paraSolicitud()->ocultaVivas(), 'an anonymous request sees the visitor\'s view');

        putenv('OWNER_TOKEN=token-de-prueba-0123456789');
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer token-de-prueba-0123456789';

        $this->assertFalse(Privacidad::paraSolicitud()->ocultaVivas());
    }
}
