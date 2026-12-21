<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ExclusionRepository;
use PHPUnit\Framework\TestCase;

/** Las palabras de las listas cerradas que ven el panel y el formulario: ni una clave de menos (se vería la clave cruda) ni de más. */
class ExclusionEtiquetasTest extends TestCase
{
    public function testCadaListaTieneExactamenteLasClavesDelRepositorio(): void
    {
        include dirname(__DIR__, 3) . '/resources/views/genealogy/_partials/exclusion-etiquetas.php';

        $esperadas = [
            'solicitantes' => ExclusionRepository::SOLICITANTES,
            'motivos' => ExclusionRepository::MOTIVOS,
            'razones' => ExclusionRepository::RAZONES,
            'hechos' => ExclusionRepository::EVENTOS,
        ];
        $this->assertSame(array_keys($esperadas), array_keys($etiquetas));
        foreach ($esperadas as $lista => $claves) {
            $this->assertSame($claves, array_keys($etiquetas[$lista]), $lista);
            foreach ($etiquetas[$lista] as $clave => $texto) {
                $this->assertNotSame('', trim($texto), "{$lista}.{$clave}");
            }
        }
    }
}
