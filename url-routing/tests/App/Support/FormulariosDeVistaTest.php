<?php

declare(strict_types=1);

namespace Tests\App\Support;

use PHPUnit\Framework\TestCase;
use Tests\Support\EvaluaAyudasDeVista;

/** Los campos y el comienzo de los formularios (src/ayudas/formularios.php). */
final class FormulariosDeVistaTest extends TestCase
{
    use EvaluaAyudasDeVista;

    public function testASingleChoiceKeepsWhatWasSentAndShowsItsError(): void
    {
        [$enviado, $nuevo] = $this->evaluar("[
            campo_opciones('motivo', '¿Por qué?', ['a' => 'Uno', 'b' => 'Dos <2>'], ['motivo' => 'b'], ['motivo' => 'Elige otra.']),
            campo_opciones('motivo', '¿Por qué?', ['a' => 'Uno'], [], []),
        ]");

        $this->assertStringContainsString('value="b" checked required> Dos &lt;2&gt;', $enviado);
        $this->assertStringContainsString('value="a" required> Uno', $enviado);
        $this->assertStringContainsString('id="error-motivo"', $enviado);
        $this->assertStringNotContainsString('checked', $nuevo);
        $this->assertStringNotContainsString('role="alert"', $nuevo);
    }

    public function testAFormStartsWithItsTokenAndItsHiddenFields(): void
    {
        [$formulario, $cantidad, $parrafo, $sinTexto] = $this->evaluar("array_slice([
            \App\Support\Nucleo\ServiceLocator::initialize(new \App\Support\Nucleo\Container()) === null,
            preg_replace('/(csrf_token\" value=\")[^\"]+/', '\\\\1X', abrir_formulario('/x/?a=1&b=2', ['id' => 7, 'n' => '<b>'], 'autocomplete=\"off\"')),
            campo_cantidad(2, 5, 'Té <verde>'),
            parrafo('uno <i>'),
            parrafo(null),
        ], 1)");

        $this->assertSame('<form action="/x/?a=1&amp;b=2" method="post" autocomplete="off"><input type="hidden" name="csrf_token" value="X">'
            . '<input type="hidden" name="id" value="7"><input type="hidden" name="n" value="&lt;b&gt;">', $formulario);
        $this->assertStringContainsString('value="2" aria-label="Cantidad de Té &lt;verde&gt;" min="1" max="5"', $cantidad);
        $this->assertSame('<p>uno &lt;i&gt;</p>', trim($parrafo));
        $this->assertSame('', $sinTexto);
    }

    public function testEveryPostFormOfTheViewsStartsWithTheHelperThatCarriesTheToken(): void
    {
        $vistas = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 3) . '/resources/views', \FilesystemIterator::SKIP_DOTS));
        foreach ($vistas as $vista) {
            $this->assertDoesNotMatchRegularExpression('/<form[^>]*method="post"/i', (string)file_get_contents($vista->getPathname()), "{$vista->getPathname()}: usa abrir_formulario()");
        }
    }
}
