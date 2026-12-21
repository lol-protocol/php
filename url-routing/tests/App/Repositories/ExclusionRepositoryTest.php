<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ExclusionRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeExclusionRepository;

/**
 * Asking for, verifying, rejecting and revoking an exclusion: what each step writes (the row and its event, together),
 * who can move it (only from the right state, and only one of two at the same time), and what it does to the
 * visibility of the person (only 'activa' hides). What it refuses to store is in ExclusionRepositoryValidacionTest;
 * its lists and the history being append-only, in ExclusionRepositoryListasTest.
 */
class ExclusionRepositoryTest extends PruebaDeExclusionRepository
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

    /** @return array<string, array{list<string>, string}> pasos previos, y el paso que debe fallar */
    public static function pasosQueNoCorresponden(): array
    {
        return [
            'verificar una ya verificada' => [['verificar'], 'verificar'],
            'verificar una rechazada' => [['rechazar'], 'verificar'],
            'verificar una revocada' => [['verificar', 'revocar'], 'verificar'],
            'rechazar una activa' => [['verificar'], 'rechazar'],
            'rechazar una ya rechazada' => [['rechazar'], 'rechazar'],
            'revocar una pendiente' => [[], 'revocar'],
            'revocar una rechazada' => [['rechazar'], 'revocar'],
            'revocar una ya revocada' => [['verificar', 'revocar'], 'revocar'],
        ];
    }

    /** @param list<string> $antes */
    #[DataProvider('pasosQueNoCorresponden')]
    public function testUnPasoDesdeUnEstadoQueNoLeCorrespondeDaFalseYNoEscribeNada(array $antes, string $paso): void
    {
        foreach (self::drivers() as [$driver]) {
            $db = $this->sitio($driver);
            $repo = new ExclusionRepository($db);
            $this->pedir($repo);
            foreach ($antes as $previo) {
                $this->dar($repo, $previo);
            }
            $antesFila = $repo->find('s-1');
            $antesEventos = $repo->eventos('s-1');

            $this->assertFalse($this->dar($repo, $paso), $driver);

            $this->assertSame($antesFila, $repo->find('s-1'), $driver);
            $this->assertSame($antesEventos, $repo->eventos('s-1'), $driver);
        }
    }

    private function dar(ExclusionRepository $repo, string $paso): bool
    {
        return match ($paso) {
            'verificar' => $repo->verificar('s-1', 'Cédula.', 'revisor-1', self::T0 + 60),
            'rechazar' => $repo->rechazar('s-1', 'otra', 'revisor-1', self::T0 + 60),
            'revocar' => $repo->revocar('s-1', 'propietario', self::T0 + 60),
        };
    }

    #[DataProvider('drivers')]
    public function testUnaSolicitudQueNoExisteDaFalse(string $driver): void
    {
        $repo = new ExclusionRepository($this->sitio($driver));

        $this->assertFalse($repo->verificar('no-existe', 'Cédula.', 'revisor-1'));
        $this->assertFalse($repo->rechazar('no-existe', 'otra', 'revisor-1'));
        $this->assertFalse($repo->revocar('no-existe', 'propietario'));
        $this->assertNull($repo->find('no-existe'));
        $this->assertSame([], $repo->eventos('no-existe'));
    }

    #[DataProvider('drivers')]
    public function testSiElEventoNoSePuedeEscribirElCambioDeEstadoSeDeshace(string $driver): void
    {
        $db = $this->sitio($driver);
        $repo = new ExclusionRepository($db);
        $this->pedir($repo);
        $db->execute('DROP TABLE exclusion_evento');

        try {
            $repo->verificar('s-1', 'Cédula.', 'revisor-1', self::T0 + 60);
            $this->fail('Debía fallar: no hay dónde escribir el evento.');
        } catch (\PDOException) {
            $this->assertSame('pendiente', $repo->find('s-1')['estado'], 'un estado sin su evento dejaría el registro sin explicación');
            $this->assertSame('Rosa', $this->nombreVisible($db));
        }
    }

    #[DataProvider('drivers')]
    public function testUnIdRepetidoNoEscribeNada(string $driver): void
    {
        $repo = new ExclusionRepository($this->sitio($driver));
        $this->pedir($repo);

        try {
            $this->pedir($repo);
            $this->fail('Debía fallar: el id ya existe.');
        } catch (\PDOException) {
            $this->assertCount(1, $repo->eventos('s-1'));
        }
    }
}
