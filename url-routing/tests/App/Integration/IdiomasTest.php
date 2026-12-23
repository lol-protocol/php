<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDeSitio;

/**
 * Languages: which pages announce their translations, the language of each part and which languages are served.
 */
class IdiomasTest extends PruebaDeSitio
{
    /** A page announces another language only when it is written in it: today that is the form to ask for a withdrawal. */
    public function testOnlyAPageWrittenInSeveralLanguagesAnnouncesThem(): void
    {
        // A person's page is Spanish text under any subdomain: no hreflang, and one address, the Spanish one.
        [, $spa] = $this->get('spa.tudominio.local', '/6128473101/');
        $this->assertStringContainsString('<link rel="canonical" href="http://spa.tudominio.local/6128473101/">', $spa);
        $this->assertStringNotContainsString('hreflang', $spa);

        [, $eng] = $this->get('eng.tudominio.local', '/6128473101/');
        $this->assertStringContainsString('<link rel="canonical" href="http://spa.tudominio.local/6128473101/">', $eng, 'the English copy is not a page of its own');
        $this->assertStringNotContainsString('hreflang', $eng);

        [, $pos] = $this->get(self::POS, '/81372047/');
        $this->assertStringNotContainsString('hreflang', $pos);
        [, $posEng] = $this->get('eng.contrastocolor.local', '/81372047/');
        $this->assertStringContainsString('<link rel="canonical" href="http://spa.contrastocolor.local/81372047/">', $posEng);

        // The form has its English texts: it names itself and its other language.
        [, $form] = $this->get('eng.tudominio.local', '/r/6128473101/');
        $this->assertStringContainsString('<link rel="canonical" href="http://eng.tudominio.local/r/6128473101/">', $form);
        $this->assertStringContainsString('<link rel="alternate" hreflang="es" href="http://spa.tudominio.local/r/6128473101/">', $form);
        $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="http://eng.tudominio.local/r/6128473101/">', $form);
        $this->assertStringContainsString('<link rel="alternate" hreflang="x-default" href="http://tudominio.local/r/6128473101/">', $form);
    }

    /** The breadcrumbs of a Spanish page under eng.: «Home» and the label are English, the names of the places are Spanish. */
    public function testTheBreadcrumbsMarkTheLanguageOfEachPart(): void
    {
        [, $eng] = $this->get('eng.tudominio.local', '/mx/jal/');
        $this->assertStringContainsString('<nav class="meta" aria-label="Breadcrumbs" lang="en">', $eng);
        $this->assertStringContainsString('<a href="/">Home</a>', $eng);
        $this->assertMatchesRegularExpression('~<a href="/mx/" lang="es">México</a>~', $eng, 'the places keep their Spanish names');
        $this->assertMatchesRegularExpression('~<span aria-current="page" lang="es">Jalisco</span>~', $eng);

        [, $spa] = $this->get('spa.tudominio.local', '/mx/jal/');
        $this->assertStringNotContainsString('<nav class="meta" aria-label="Migas de pan" lang=', $spa);
        $this->assertStringNotContainsString('lang="es">México', $spa, 'nothing to mark when frame and page speak the same language');
    }

    /** The page declares the language its text is in: Spanish body under eng. is not English, only its header and footer are. */
    public function testThePageDeclaresTheLanguageItIsWrittenIn(): void
    {
        // A person's page under eng.: Spanish body, English header and footer.
        [, $persona] = $this->get('eng.tudominio.local', '/6128473101/');
        $this->assertStringContainsString('<html lang="es">', $persona);
        $this->assertStringContainsString('<header lang="en">', $persona);
        $this->assertStringContainsString('<footer class="pie meta" lang="en">', $persona);
        $this->assertStringContainsString('Ask for this page to be withdrawn', $persona, 'the footer says it in English');

        // The home page too (the deploy smoke test looks at it): Spanish page, English header.
        [, $inicio] = $this->get('eng.tudominio.local', '/');
        $this->assertStringContainsString('<html lang="es">', $inicio);
        $this->assertStringContainsString('<header lang="en">', $inicio);

        // The same page under spa. needs no marks.
        [, $spa] = $this->get('spa.tudominio.local', '/6128473101/');
        $this->assertStringContainsString('<html lang="es">', $spa);
        $this->assertStringNotContainsString('<header lang=', $spa);
        $this->assertStringNotContainsString('<footer class="pie meta" lang=', $spa);

        // What is written in English, whole, says so at the top and marks nothing inside.
        foreach (['/r/6128473101/', '/999999999/'] as $ruta) {
            [, $ingles] = $this->get('eng.tudominio.local', $ruta);
            $this->assertStringContainsString('<html lang="en">', $ingles, $ruta);
            $this->assertStringNotContainsString('<header lang=', $ingles, $ruta);
        }
    }

    public function testALanguageIsServedOnlyOnceItIsListed(): void
    {
        $activos = ['IDIOMAS_ACTIVOS' => 'spa,eng,fra'];

        // French is listed but has no lang/ table yet: its pages are the Spanish ones, so it announces nothing in French.
        [, $fr] = $this->get('fra.tudominio.local', '/r/6128473101/', entorno: $activos);
        $this->assertStringContainsString('<html lang="es">', $fr, 'its texts are Spanish, and the page says so');
        $this->assertStringNotContainsString('hreflang="fr"', $fr, 'no French texts: it must not be announced');
        $this->assertStringContainsString('hreflang="en" href="http://eng.tudominio.local/r/6128473101/"', $fr, 'the languages that are written are');
        $this->assertStringContainsString('<link rel="canonical" href="http://spa.tudominio.local/r/6128473101/">', $fr);

        // Known but not listed: not a language here, so the Spanish page, with no hreflang for it.
        [, $de] = $this->get('deu.tudominio.local', '/r/6128473101/', entorno: $activos);
        $this->assertStringContainsString('<html lang="es">', $de);
        $this->assertStringNotContainsString('hreflang="de"', $de);

        // Without the setting, French is not announced either.
        [, $sin] = $this->get('spa.tudominio.local', '/r/6128473101/');
        $this->assertStringNotContainsString('hreflang="fr"', $sin);
    }
}
