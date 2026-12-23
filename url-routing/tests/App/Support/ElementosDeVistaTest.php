<?php

declare(strict_types=1);

namespace Tests\App\Support;

use PHPUnit\Framework\TestCase;
use Tests\Support\EvaluaAyudasDeVista;

/** Los trozos de HTML de src/ayudas/ (elementos, secciones y formularios): qué escriben y que escapan lo que reciben. */
final class ElementosDeVistaTest extends TestCase
{
    use EvaluaAyudasDeVista;

    public function testTheHtmlHelpersEscapeWhatTheyReceive(): void
    {
        [$ancla, $soloUrl, $lista, $vacia, $error, $sinError] = $this->evaluar("[
            ancla('/a?b=1&c=\"', '<b>x</b>'),
            ancla('/r/1/'),
            lista_de_enlaces([['n' => 'uno', 'd' => '<i>'], ['n' => 'dos', 'd' => '']], 'Nada.', fn(\$f) => [ancla('/', \$f['n']), \$f['d']]),
            lista_de_enlaces([], 'Nada <aquí>.', fn(\$f) => ['', '']),
            error_de_campo(['contacto' => 'Falta <algo>'], 'contacto'),
            error_de_campo([], 'contacto') . error_descrito_en([], 'contacto'),
        ]");

        $this->assertSame('<a href="/a?b=1&amp;c=&quot;">&lt;b&gt;x&lt;/b&gt;</a>', $ancla);
        $this->assertSame('<a href="/r/1/">/r/1/</a>', $soloUrl);
        $this->assertStringContainsString('<li><a href="/">uno</a> <span class="meta">&lt;i&gt;</span></li>', $lista);
        $this->assertStringContainsString('<li><a href="/">dos</a></li>', $lista, 'no empty span without a detail');
        $this->assertSame('<p class="vacio">Nada &lt;aquí&gt;.</p>', trim($vacia));
        $this->assertSame('<p class="meta" id="error-contacto" role="alert">Falta &lt;algo&gt;</p>', $error);
        $this->assertSame('', $sinError);
    }

    public function testTheSectionBarMarksOnlyTheCurrentOne(): void
    {
        [$paginas, $pasos] = $this->evaluar("[
            secciones('Partes <de>', [0 => 'Ficha', 2 => 'Editar'], 2, fn(int \$c): string => \"/x/{\$c}/\"),
            secciones('Pasos', ['Uno', 'Dos'], 0, fn(int \$c): string => '/', 'step'),
        ]");

        $this->assertStringContainsString('aria-label="Partes &lt;de&gt;"', $paginas);
        $this->assertStringContainsString('<a href="/x/0/">Ficha</a>', $paginas);
        $this->assertStringContainsString('<a href="/x/2/" aria-current="page">Editar</a>', $paginas);
        $this->assertSame(1, substr_count($pasos, 'aria-current'));
        $this->assertStringContainsString('aria-current="step">Uno', $pasos);
    }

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

    public function testATableTakesTheClassOfEachColumnAndSaysWhenThereIsNothing(): void
    {
        [$tabla, $vacia, $sinFrase] = $this->evaluar("[
            tabla(['Qué <es>', 'Precio' => 'num'], [['n' => 'uno']], fn(\$f) => [esc(\$f['n']), '<b>3</b>'], 'Nada.', '<tr><td>pie</td></tr>'),
            tabla(['Qué'], [], fn(\$f) => [''], 'Nada <aquí>.'),
            tabla(['Qué'], [], fn(\$f) => ['']),
        ]");

        $this->assertStringContainsString('<thead><tr><th>Qué &lt;es&gt;</th><th class="num">Precio</th></tr></thead>', $tabla);
        $this->assertStringContainsString('<tr><td>uno</td><td class="num"><b>3</b></td></tr>', $tabla);
        $this->assertStringContainsString('<tfoot><tr><td>pie</td></tr></tfoot>', $tabla);
        $this->assertSame('<p class="vacio">Nada &lt;aquí&gt;.</p>', trim($vacia));
        $this->assertStringContainsString('<thead><tr><th>Qué</th></tr></thead>', $sinFrase, 'with nothing to say, the empty table');
    }
}
