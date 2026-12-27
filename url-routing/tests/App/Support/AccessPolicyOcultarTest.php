<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\AccessPolicy;

/** AccessPolicy: ocultar parece una página inexistente y pedir credenciales es un 401 solo si hay token. */
final class AccessPolicyOcultarTest extends PruebaDeAccessPolicy
{

    public function testHidingLooksLikeAMissingPage(): void
    {
        $cuerpo = AccessPolicy::ocultar();

        $this->assertSame(404, http_response_code());
        $this->assertSame(\App\Support\Web\ErrorPage::pagina(404, \App\Support\Web\ErrorPage::NO_ENCONTRADA), $cuerpo);
    }

    public function testAskingForCredentialsWithATokenIsA401(): void
    {
        putenv('OWNER_TOKEN=' . self::TOKEN);

        $cuerpo = AccessPolicy::pedirCredenciales();

        $this->assertSame(401, http_response_code());
        $this->assertStringContainsString('401', $cuerpo);
        $this->assertStringNotContainsString(self::TOKEN, $cuerpo);
    }

    /** Nobody could answer a challenge without a token, so it must not be offered: it is a plain 404. */
    public function testAskingForCredentialsWithoutATokenIsTheSame404AsHiding(): void
    {
        $cuerpo = AccessPolicy::pedirCredenciales();

        $this->assertSame(404, http_response_code());
        $this->assertSame(\App\Support\Web\ErrorPage::pagina(404, \App\Support\Web\ErrorPage::NO_ENCONTRADA), $cuerpo);
    }

    /** The 404 of a hidden page is the one BaseController sends for a missing one, byte for byte. */
    public function testTheHiddenBodyMatchesTheControllersNotFound(): void
    {
        $controlador = new class extends \App\Controllers\BaseController {
            public function paginaNoEncontrada(): string
            {
                return $this->noEncontrado();
            }
        };

        $this->assertSame($controlador->paginaNoEncontrada(), AccessPolicy::ocultar());
    }
}
