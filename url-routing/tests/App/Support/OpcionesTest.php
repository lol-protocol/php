<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Cli\Opciones;
use PHPUnit\Framework\TestCase;

final class OpcionesTest extends TestCase
{
    public function testEnteroReadsOnlyDigitsOfThatOption(): void
    {
        $this->assertSame(12, Opciones::entero('--meses=12', 'meses'));
        $this->assertSame(0, Opciones::entero('--meses=0', 'meses'));
        $this->assertNull(Opciones::entero('--meses=-1', 'meses'));
        $this->assertNull(Opciones::entero('--meses=', 'meses'));
        $this->assertNull(Opciones::entero('--meses=1x', 'meses'));
        $this->assertNull(Opciones::entero('--horas=12', 'meses'), 'another option is not this one');
        $this->assertNull(Opciones::entero('x--meses=12', 'meses'));
    }

    public function testValorReadsAnyNonEmptyTextIncludingNewLines(): void
    {
        $this->assertSame('/var/copias', Opciones::valor('--destino=/var/copias', 'destino'));
        $this->assertSame("a\nb", Opciones::valor("--nota=a\nb", 'nota'));
        $this->assertSame('a=b', Opciones::valor('--nota=a=b', 'nota'), 'the value may carry an equals sign');
        $this->assertNull(Opciones::valor('--destino=', 'destino'));
        $this->assertNull(Opciones::valor('--destino', 'destino'));
    }

    public function testThePatternLimitsWhatIsAccepted(): void
    {
        $this->assertSame('genealogy,pos', Opciones::valor('--sitios=genealogy,pos', 'sitios', '[a-z0-9_,]+'));
        $this->assertNull(Opciones::valor('--sitios=Genealogy', 'sitios', '[a-z0-9_,]+'));
        $this->assertSame('cifrar-para', Opciones::valor('--a.b=cifrar-para', 'a.b'), 'the name is taken literally');
        $this->assertNull(Opciones::valor('--aXb=1', 'a.b'));
    }
}
