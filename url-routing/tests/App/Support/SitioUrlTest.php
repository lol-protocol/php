<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Web\SitioUrl;
use PHPUnit\Framework\TestCase;

final class SitioUrlTest extends TestCase
{
    private const CLAVE = 'SITE_URL_PRUEBA_SITIOURL';

    protected function tearDown(): void
    {
        putenv(self::CLAVE);
        unset($_SERVER['HTTP_HOST'], $_SERVER['HTTPS']);
    }

    public function testTheConfiguredAddressWinsAndLosesItsTrailingSlash(): void
    {
        putenv(self::CLAVE . '=https://conce.test/');

        $this->assertSame('https://conce.test', SitioUrl::de(self::CLAVE));
        $this->assertSame('https://conce.test', SitioUrl::de(self::CLAVE, 'https://TU-DOMINIO'));
    }

    public function testWithoutItTheRequestIsUsedAndOnlyThenTheFallbackOfAScript(): void
    {
        $_SERVER['HTTP_HOST'] = 'Eng.Conce.Test';
        $this->assertSame('http://eng.conce.test', SitioUrl::de(self::CLAVE));
        $this->assertSame('https://TU-DOMINIO', SitioUrl::de(self::CLAVE, 'https://TU-DOMINIO'), 'a script has no request: it says what to put');
    }

    public function testAHostHeaderThatIsNotAHostNameIsNotTrusted(): void
    {
        $_SERVER['HTTP_HOST'] = 'malo.test/"><script>';

        $this->assertSame('http://localhost', SitioUrl::de(self::CLAVE));
    }
}
