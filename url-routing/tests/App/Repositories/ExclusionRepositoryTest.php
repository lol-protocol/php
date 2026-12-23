<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ExclusionRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeExclusionTransiciones;

/**
 * ExclusionRepository: asking, verifying, revoking and rejecting an exclusion.
 */
class ExclusionRepositoryTest extends PruebaDeExclusionTransiciones
{
    #[DataProvider('drivers')]
    public function testSolicitarGuardaLaFilaPendienteYSuEventoYNoOcultaANadie(string $driver): void
    {
        $db = $this->sitio($driver);
        $repo = new ExclusionRepository($db);

        $this->pedir($repo);

        $fila = $repo->find('s-1');
        $this->assertNotNull($fila);
        $this->assertSame(
            ['pendiente', 'familiar_fallecido', 'asociacion_con_familiar', null, null, self::PERSONA],
            [$fila['estado'], $fila['solicitante'], $fila['motivo'], $fila['prueba'], $fila['razon'], (int)$fila['persona_id']]
        );
        $this->assertSame([['orden' => 1, 'tipo' => 'solicitada', 'actor' => 'quien-pide']], array_map(
            static fn(array $e): array => ['orden' => (int)$e['orden'], 'tipo' => $e['tipo'], 'actor' => $e['actor']],
            $repo->eventos('s-1')
        ));
        $this->assertSame('Rosa', $this->nombreVisible($db), 'una pendiente no oculta');
        $this->assertSame(['s-1'], array_column($repo->pendientes(), 'id'));
    }

    #[DataProvider('drivers')]
    public function testVerificarOcultaALaPersonaYRevocarLaVuelveAMostrar(string $driver): void
    {
        $db = $this->sitio($driver);
        $repo = new ExclusionRepository($db);
        $this->pedir($repo);

        $this->assertTrue($repo->verificar('s-1', "Cédula vista,\ncon el apellido que dice.", 'revisor-1', self::T0 + 60));
        $this->assertSame(Privacidad::NOMBRE_PRIVADO, $this->nombreVisible($db), 'una activa oculta');
        $this->assertSame([], $repo->pendientes());

        $this->assertTrue($repo->revocar('s-1', 'propietario', self::T0 + 120));
        $this->assertSame('Rosa', $this->nombreVisible($db), 'una revocada ya no oculta');

        $fila = $repo->find('s-1');
        $this->assertSame('revocada', $fila['estado']);
        $this->assertSame("Cédula vista,\ncon el apellido que dice.", $fila['prueba'], 'la prueba se conserva');
        $this->assertSame(
            [[1, 'solicitada', 'quien-pide'], [2, 'verificada', 'revisor-1'], [3, 'revocada', 'propietario']],
            array_map(static fn(array $e): array => [(int)$e['orden'], $e['tipo'], $e['actor']], $repo->eventos('s-1'))
        );
    }

    #[DataProvider('drivers')]
    public function testRechazarGuardaLaRazonDeLaListaYNoOcultaANadie(string $driver): void
    {
        $db = $this->sitio($driver);
        $repo = new ExclusionRepository($db);
        $this->pedir($repo);

        $this->assertTrue($repo->rechazar('s-1', 'sin_prueba_suficiente', 'revisor-1', self::T0 + 60));

        $fila = $repo->find('s-1');
        $this->assertSame(['rechazada', 'sin_prueba_suficiente', null], [$fila['estado'], $fila['razon'], $fila['prueba']]);
        $this->assertSame('Rosa', $this->nombreVisible($db));
        $this->assertSame(['solicitada', 'rechazada'], array_column($repo->eventos('s-1'), 'tipo'));
    }
}
