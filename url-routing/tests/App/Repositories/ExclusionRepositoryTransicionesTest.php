<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ExclusionRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeExclusionTransiciones;

/**
 * ExclusionRepository: a step from a state it does not belong to, or on a request that does not exist, gives false and writes nothing.
 */
class ExclusionRepositoryTransicionesTest extends PruebaDeExclusionTransiciones
{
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
}
