<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Web\FormularioPublico;
use PHPUnit\Framework\TestCase;

final class FormularioPublicoTest extends TestCase
{
    public function testTheDetalleMustHaveTextFitAndBeUtf8(): void
    {
        $this->assertFalse(FormularioPublico::detalleInvalido('Hola'));
        $this->assertFalse(FormularioPublico::detalleInvalido(str_repeat('ñ', FormularioPublico::MAX_DETALLE)));
        $this->assertTrue(FormularioPublico::detalleInvalido(''));
        $this->assertTrue(FormularioPublico::detalleInvalido(str_repeat('a', FormularioPublico::MAX_DETALLE + 1)));
        $this->assertTrue(FormularioPublico::detalleInvalido("mal \xC3\x28 utf8"));
    }

    public function testTheContactoMustBeAnEmailOfReasonableSize(): void
    {
        $this->assertFalse(FormularioPublico::contactoInvalido('alguien@ejemplo.test'));
        $this->assertTrue(FormularioPublico::contactoInvalido(''));
        $this->assertTrue(FormularioPublico::contactoInvalido('sin-arroba'));
        $this->assertTrue(FormularioPublico::contactoInvalido(str_repeat('a', FormularioPublico::MAX_CONTACTO) . '@ejemplo.test'));
    }

    public function testTheDecoyFieldHasTheNameTheViewsWrite(): void
    {
        $this->assertSame('sitio_web', FormularioPublico::CAMPO_TRAMPA);
    }
}
