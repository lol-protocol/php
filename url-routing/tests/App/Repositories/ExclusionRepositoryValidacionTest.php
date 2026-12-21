<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ExclusionRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeExclusionRepository;

/**
 * What the repository refuses to store before writing anything (a bad id, persona, list value, actor or proof), and
 * the longest proof and actor it does keep.
 */
class ExclusionRepositoryValidacionTest extends PruebaDeExclusionRepository
{
    /** @return array<string, array{callable(ExclusionRepository): mixed}> */
    public static function entradasInvalidas(): array
    {
        $ok = ['s-2', self::PERSONA, 'persona', 'otro', 'a-1'];

        return [
            'persona cero' => [static fn(ExclusionRepository $r) => $r->solicitar('s-2', 0, 'persona', 'otro', 'a-1')],
            'persona negativa' => [static fn(ExclusionRepository $r) => $r->solicitar('s-2', -5, 'persona', 'otro', 'a-1')],
            'solicitante fuera de la lista' => [static fn(ExclusionRepository $r) => $r->solicitar('s-2', self::PERSONA, 'es judío', 'otro', 'a-1')],
            'motivo de texto libre' => [static fn(ExclusionRepository $r) => $r->solicitar('s-2', self::PERSONA, 'persona', 'porque es masón', 'a-1')],
            'id vacío' => [static fn(ExclusionRepository $r) => $r->solicitar('  ', self::PERSONA, 'persona', 'otro', 'a-1')],
            'id con salto de línea' => [static fn(ExclusionRepository $r) => $r->solicitar("a\nb", self::PERSONA, 'persona', 'otro', 'a-1')],
            'id de 65 caracteres' => [static fn(ExclusionRepository $r) => $r->solicitar(str_repeat('x', 65), self::PERSONA, 'persona', 'otro', 'a-1')],
            'actor vacío' => [static fn(ExclusionRepository $r) => $r->solicitar('s-2', self::PERSONA, 'persona', 'otro', '')],
            'actor con NUL' => [static fn(ExclusionRepository $r) => $r->solicitar('s-2', self::PERSONA, 'persona', 'otro', "a\0")],
            'UTF-8 inválido' => [static fn(ExclusionRepository $r) => $r->solicitar('s-2', self::PERSONA, 'persona', 'otro', "\xC3\x28")],
            'prueba vacía' => [static fn(ExclusionRepository $r) => $r->verificar('s-1', "  \n ", 'revisor-1')],
            'prueba de 1001 caracteres' => [static fn(ExclusionRepository $r) => $r->verificar('s-1', str_repeat('x', 1001), 'revisor-1')],
            'prueba con carácter de control' => [static fn(ExclusionRepository $r) => $r->verificar('s-1', "Cédula\x07", 'revisor-1')],
            'razón de texto libre' => [static fn(ExclusionRepository $r) => $r->rechazar('s-1', 'No es de esa religión.', 'revisor-1')],
            'razón vacía' => [static fn(ExclusionRepository $r) => $r->rechazar('s-1', '', 'revisor-1')],
            'actor vacío al verificar' => [static fn(ExclusionRepository $r) => $r->verificar('s-1', 'Cédula.', '')],
            'actor vacío al revocar' => [static fn(ExclusionRepository $r) => $r->revocar('s-1', '')],
        ];
    }

    /** @param callable(ExclusionRepository): mixed $paso */
    #[DataProvider('entradasInvalidas')]
    public function testLoQueNoEsValidoSeRechazaAntesDeEscribirNada(callable $paso): void
    {
        foreach (self::drivers() as [$driver]) {
            $repo = new ExclusionRepository($this->sitio($driver));
            $this->pedir($repo);
            $antes = [$repo->find('s-1'), $repo->eventos('s-1'), $repo->find('s-2')];

            try {
                $paso($repo);
                $this->fail("{$driver}: debía rechazarse.");
            } catch (\InvalidArgumentException) {
                $this->assertSame($antes, [$repo->find('s-1'), $repo->eventos('s-1'), $repo->find('s-2')], $driver);
            }
        }
    }

    #[DataProvider('drivers')]
    public function testUnaPruebaDeMilCaracteresYUnActorDeSesentaYCuatroSeGuardan(string $driver): void
    {
        $repo = new ExclusionRepository($this->sitio($driver));
        $repo->solicitar(str_repeat('i', 64), self::PERSONA, 'persona', 'otro', str_repeat('a', 64), self::T0);

        $this->assertTrue($repo->verificar(str_repeat('i', 64), str_repeat('ñ', 1000), str_repeat('r', 64), self::T0 + 1));
        $this->assertSame(1000, mb_strlen((string)$repo->find(str_repeat('i', 64))['prueba']));
    }
}
