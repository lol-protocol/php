<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDeSitio;

/** La cabecera de la genealogía muestra la marca configurada (escapada) o una de respaldo. */
final class PagesCabeceraTest extends PruebaDeSitio
{

    /** The brand comes from .env, not from the view: the genealogy header and title follow SITE_NAME_GENEALOGY. */
    public function testTheGenealogyHeaderShowsTheConfiguredBrand(): void
    {
        [, $body] = $this->get(self::GENEALOGIA, '/', entorno: ['SITE_NAME_GENEALOGY' => 'conce.com']);

        $this->assertStringContainsString('<a class="marca" href="/">conce.com</a>', $body);
        $this->assertStringContainsString(' · conce.com</title>', $body);
    }

    /** Nothing configured (or blank) leaves the plain name of the site; the POS keeps its own name either way. */
    public function testTheGenealogyHeaderFallsBackWhenNoBrandIsConfigured(): void
    {
        foreach ([[], ['SITE_NAME_GENEALOGY' => '  ']] as $entorno) {
            [, $body] = $this->get(self::GENEALOGIA, '/', entorno: $entorno);
            $this->assertStringContainsString('<a class="marca" href="/">Genealogía</a>', $body);
        }

        [, $body] = $this->get(self::POS, '/', entorno: ['SITE_NAME_GENEALOGY' => 'conce.com']);
        $this->assertStringContainsString('<a class="marca" href="/">Contrastocolor</a>', $body);
        $this->assertStringNotContainsString('conce.com', $body);
    }

    /** The brand is text a deployer types: it must come out escaped. */
    public function testTheConfiguredBrandIsEscaped(): void
    {
        [, $body] = $this->get(self::GENEALOGIA, '/', entorno: ['SITE_NAME_GENEALOGY' => '<b>x</b> & "y"']);

        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt; &amp; &quot;y&quot;', $body);
        $this->assertStringNotContainsString('<b>x</b>', $body);
    }
}
