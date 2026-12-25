<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ExclusionPanel;
use App\Repositories\Genealogy\ExclusionRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeExclusionRepository;

/** El bloqueo temporal y el aviso de las solicitudes: pedirlo no oculta, aplicarlo sí, y termina al decidirse la solicitud. */
final class ExclusionBloqueoTest extends PruebaDeExclusionRepository
{
    #[DataProvider('drivers')]
    public function testOcultaDesdeQueSeAplicaHastaQueSeDecide(string $driver): void
    {
        $db = $this->sitio($driver);
        $repo = new ExclusionRepository($db);
        $repo->solicitar('s-1', self::PERSONA, 'persona', 'seguridad', 'x', self::T0, pideBloqueo: true);
        $this->assertSame('Rosa', $this->nombreVisible($db), 'pedirlo no oculta');

        $this->assertTrue($repo->bloquear('s-1', 'Cédula vista.', 'revisor', self::T0 + 60));
        $this->assertSame(Privacidad::NOMBRE_PRIVADO, $this->nombreVisible($db));
        $this->assertFalse($repo->bloquear('s-1', 'Otra.', 'propietario', self::T0 + 90), 'ya estaba');
        $bloqueo = $repo->bloqueoDe('s-1');
        $this->assertSame('revisor', $bloqueo['actor']);
        $this->assertNotSame($bloqueo['pedido_en'], $bloqueo['aplicado_en'], 'conserva cuándo se pidió');
        $this->assertArrayNotHasKey('prueba', $bloqueo);

        $this->assertTrue($repo->rechazar('s-1', 'no_corresponde', 'revisor', self::T0 + 120));
        $this->assertSame('Rosa', $this->nombreVisible($db), 'rechazada: termina el bloqueo');
    }

    #[DataProvider('drivers')]
    public function testUnaRevocadaQueEstuvoBloqueadaSeVuelveAMostrar(string $driver): void
    {
        $db = $this->sitio($driver);
        $repo = new ExclusionRepository($db);
        $this->pedir($repo);

        $this->assertTrue($repo->bloquear('s-1', 'Cédula vista.', 'revisor', self::T0 + 60), 'aunque no lo marcara en el formulario');
        $repo->verificar('s-1', 'Cédula vista.', 'revisor', self::T0 + 70);
        $this->assertSame(Privacidad::NOMBRE_PRIVADO, $this->nombreVisible($db));
        $repo->revocar('s-1', 'revisor', self::T0 + 80);
        $this->assertSame('Rosa', $this->nombreVisible($db));
        $this->assertFalse($repo->bloquear('s-1', 'Otra.', 'revisor'), 'ya se decidió');
        $this->assertFalse($repo->bloquear('no-existe', 'Otra.', 'revisor'));
        $this->expectException(\InvalidArgumentException::class);
        $repo->bloquear('s-1', ' ', 'revisor');
    }

    #[DataProvider('drivers')]
    public function testLosQueEsperanRespuestaASuBloqueoVanPrimero(string $driver): void
    {
        $db = $this->sitio($driver);
        $repo = new ExclusionRepository($db);
        foreach (['a' => false, 'b' => false, 'c' => true, 'd' => true] as $id => $pide) {
            $repo->solicitar($id, ord($id), 'persona', 'otro', 'x', self::T0 + ord($id), pideBloqueo: $pide);
        }
        $repo->bloquear('c', 'Vista.', 'revisor');

        $this->assertSame(['d', 'a', 'b', 'c'], array_column((new ExclusionPanel($db))->cola()['pendientes'], 'id'));
    }

    #[DataProvider('drivers')]
    public function testElAvisoCuentaCadaUnaUnaVezYLosBloqueosQueEsperan(string $driver): void
    {
        $repo = new ExclusionRepository($this->sitio($driver));
        $nada = ['total' => 0, 'bloqueos' => 0, 'desde' => ''];
        $this->assertSame($nada, $repo->avisarNuevas());
        $repo->solicitar('b', 2, 'persona', 'otro', 'x', self::T0 + 86400, pideBloqueo: true);
        $repo->solicitar('a', 1, 'persona', 'otro', 'x', self::T0);
        $dos = ['total' => 2, 'bloqueos' => 1, 'desde' => gmdate('Y-m-d', self::T0)];

        $this->assertSame($dos, $repo->avisarNuevas());
        $this->assertSame($nada, $repo->avisarNuevas(), 'cada una se anuncia una vez');
        $this->assertSame($dos, $repo->enEspera(), 'y sigue en el recordatorio');
        $repo->bloquear('b', 'Vista.', 'revisor');
        $this->assertSame(0, $repo->enEspera()['bloqueos']);
    }
}
