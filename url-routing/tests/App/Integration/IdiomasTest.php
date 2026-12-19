<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDeSitio;

/**
 * El idioma de cada página: lo que anuncia, el de sus partes y cómo se sirve el inglés.
 * Extremo a extremo, como PagesTest: ver PruebaDeSitio.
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

    /**
     * The subdomain is the language: eng. says the header, the errors and the withdrawal form in English, and the
     * Spanish site says the same things in Spanish. What goes through t() is translated; the rest of the views is not.
     */
    public function testAnErrorAndTheHeaderAreInEnglishOnTheEnglishSubdomain(): void
    {
        [$codigo, $cuerpo] = $this->get('eng.' . self::GENEALOGIA, '/999999999/');

        $this->assertSame(404, $codigo);
        $this->assertStringContainsString('<html lang="en">', $cuerpo);
        $this->assertStringContainsString('<h1>404 - Page not found</h1>', $cuerpo);
        $this->assertStringContainsString('Back to home', $cuerpo);
        $this->assertStringContainsString('>People</option>', $cuerpo, 'the search types of the header');
        $this->assertStringContainsString('>My account</a>', $cuerpo);
        $this->assertStringNotContainsString('Página no encontrada', $cuerpo);

        [, $espanol] = $this->get(self::GENEALOGIA, '/999999999/');
        $this->assertStringContainsString('<h1>404 - Página no encontrada</h1>', $espanol, 'and the Spanish site is unchanged');
        $this->assertStringContainsString('>Personas</option>', $espanol);
    }

    public function testThePosSaysItsHeaderAndItsErrorsInEnglishToo(): void
    {
        [$codigo, $cuerpo] = $this->get('eng.' . self::POS, '/9999999999/');

        $this->assertSame(404, $codigo);
        $this->assertStringContainsString('<h1>404 - Page not found</h1>', $cuerpo);
        $this->assertStringContainsString('>Products</option>', $cuerpo);
        $this->assertStringContainsString('>Cart</a>', $cuerpo);
        $this->assertStringContainsString('Browse the catalog', $cuerpo);
    }

    public function testTheWithdrawalFormAndItsErrorsAreInEnglishOnTheEnglishSubdomain(): void
    {
        $host = 'eng.' . self::GENEALOGIA;
        [$codigo, $cuerpo, $sid] = $this->get($host, '/r/6128473105/');

        $this->assertSame(200, $codigo);
        foreach (['Ask for a page to be withdrawn', 'Reason', 'It is about me', 'It breaks the terms of use', 'Your e-mail, so we can answer you', 'Send the request'] as $texto) {
            $this->assertStringContainsString($texto, $cuerpo, $texto);
        }
        $this->assertStringNotContainsString('Enviar el pedido', $cuerpo);

        [, $persona] = $this->get($host, '/6128473105/');
        $this->assertStringContainsString('Ask for this page to be withdrawn', $persona, 'the footer of a page of a person');
        $this->assertStringContainsString('Ask to see, correct or delete my data', $persona);

        preg_match('/name="csrf_token" value="([^"]+)"/', $cuerpo, $m);
        [$estado, $errores] = $this->post($host, '/r/6128473105/', ['detalle' => '', 'contacto' => 'no-es-un-correo'], $sid, $m[1]);
        $this->assertSame(422, $estado);
        $this->assertStringContainsString('Choose a reason.', $errores);
        $this->assertStringContainsString('Tell us what should be withdrawn and why, in up to 2000 characters.', $errores, 'the mark {max} is filled in');
        $this->assertStringContainsString('Enter an e-mail where we can answer you.', $errores);

        [, $espanol] = $this->get(self::GENEALOGIA, '/r/6128473105/');
        $this->assertStringContainsString('Enviar el pedido', $espanol);
        $this->assertStringContainsString('Habla de mí', $espanol);
    }

    public function testAnActiveLanguageWithNoTranslationYetSaysItInSpanish(): void
    {
        [$codigo, $cuerpo] = $this->get('fra.' . self::GENEALOGIA, '/999999999/', entorno: ['IDIOMAS_ACTIVOS' => 'spa,eng,fra']);

        $this->assertSame(404, $codigo);
        $this->assertStringContainsString('<html lang="es">', $cuerpo, 'there is no French table yet: the page is Spanish, whatever the subdomain');
        $this->assertStringNotContainsString('lang="fr"', $cuerpo);
        $this->assertStringContainsString('<h1>404 - Página no encontrada</h1>', $cuerpo, 'but there is no French table yet: Spanish, not a key');
    }
}
