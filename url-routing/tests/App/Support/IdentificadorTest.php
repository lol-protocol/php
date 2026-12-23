<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Repositories\Genealogy\RetiroRepository;
use App\Support\Datos\Identificador;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IdentificadorTest extends TestCase
{
    public function testPlainWordsPass(): void
    {
        Identificador::alias('p');
        Identificador::alias('Personas_2');
        Identificador::palabra('suceso', 'tipo');
        Identificador::columna('id');
        Identificador::columna('rr.recurso_id');
        $this->addToAssertionCount(5);
    }

    /** @return array<string, array{0: string}> */
    public static function textosPeligrosos(): array
    {
        return [
            'comilla' => ["x' OR '1'='1"],
            'punto y coma' => ['p; DROP TABLE personas'],
            'vacío' => [''],
            'empieza con número' => ['1p'],
            'espacio' => ['p q'],
            'comentario' => ['p--'],
            'salto de línea final' => ["p\n"],
        ];
    }

    #[DataProvider('textosPeligrosos')]
    public function testNothingThatIsNotAWordIsInterpolated(string $texto): void
    {
        foreach (['alias' => fn() => Identificador::alias($texto), 'palabra' => fn() => Identificador::palabra($texto, 'tipo'), 'columna' => fn() => Identificador::columna($texto)] as $comprobacion) {
            try {
                $comprobacion();
                $this->fail("«{$texto}» no debería valer");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString($texto, $e->getMessage());
            }
        }
    }

    public function testAWordWithCapitalsIsAnAliasButNotAPalabra(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Identificador::palabra('Suceso', 'tipo');
    }

    public function testSqlRetiradoRefusesAColumnThatIsNotAColumn(): void
    {
        $this->assertStringContainsString("rr.tipo = 'persona' AND rr.recurso_id = p.id", RetiroRepository::sqlRetirado('persona', 'p.id'));
        $this->expectException(\InvalidArgumentException::class);
        RetiroRepository::sqlRetirado('persona', '1) OR (1=1');
    }
}
