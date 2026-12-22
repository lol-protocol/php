<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDeCabeceras;

/**
 * The script, the content policy, the private marks, the account's credentials and Vary on the built-in server; see CabecerasDePaginasOcultasTest.
 */
class ResponseHeadersSeguridadTest extends PruebaDeCabeceras
{
    /** The script is a plain file under public/: a real web server serves it itself, the built-in one is let to. */
    public function testTheScriptIsServedAndNothingElseUnderPublic(): void
    {
        $script = $this->pedirAlServidor(self::GENEALOGIA, '/b.js');
        $this->assertSame(200, $script['status']);
        $this->assertStringContainsString('IntersectionObserver', $script['body']);
        $this->assertMatchesRegularExpression('#javascript#', $script['headers']['content-type'][0] ?? '');

        $this->assertSame(404, $this->pedirAlServidor(self::GENEALOGIA, '/.htaccess')['status'], 'a dotfile');
        $this->assertSame(404, $this->pedirAlServidor(self::GENEALOGIA, '/index.php')['status'], 'the front controller is not a file to read');
        foreach (['/../src/Support/Rutas/Router.php', '/..%2fsrc%2fSupport%2fRutas%2fRouter.php', '/../.env.example'] as $fuera) {
            $respuesta = $this->pedirAlServidor(self::GENEALOGIA, $fuera);
            $this->assertStringNotContainsString('<?php', $respuesta['body'], $fuera);
            $this->assertStringNotContainsString('IDS_DIGITO_VERIFICADOR', $respuesta['body'], $fuera);
        }
    }

    /** No browser here: at least that the script is valid JavaScript, when node is around. */
    public function testTheScriptParses(): void
    {
        if (trim((string)shell_exec('command -v node')) === '') {
            $this->markTestSkipped('node is not installed');
        }
        exec('node --check ' . escapeshellarg(dirname(__DIR__, 3) . '/public/b.js') . ' 2>&1', $salida, $codigo);

        $this->assertSame(0, $codigo, implode("\n", $salida));
    }

    public function testAGroupThatNeverExistedIsStillA404(): void
    {
        $this->assertSame(404, $this->pedirAlServidor(self::GENEALOGIA, '/582398/')['status']);
    }

    /** The policy of privacy says no third party gets anything from a visit: the browser is told the same, on both sites. */
    public function testTheContentPolicyOnlyAllowsTheSitesOwnResources(): void
    {
        foreach ([self::GENEALOGIA, self::POS] as $host) {
            $csp = $this->pedirAlServidor($host, '/')['headers']['content-security-policy'][0] ?? '';

            $this->assertNotSame('', $csp, "{$host}: no Content-Security-Policy");
            $this->assertStringNotContainsString('http', $csp, "{$host}: a policy that names an origin or scheme such as https: lets a third party in");
            $this->assertStringNotContainsString('*', $csp, "{$host}: no wildcard");
            foreach (["default-src 'self'", "script-src 'self'", "img-src 'self' data:", "font-src 'self'", "connect-src 'self'", "form-action 'self'", "frame-ancestors 'none'"] as $directiva) {
                $this->assertStringContainsString($directiva, $csp, "{$host}: {$directiva}");
            }
        }
    }

    /** The owner's pages do depend on who asks, so a shared cache must not keep them. */
    public function testTheOwnersPagesAreMarkedPrivate(): void
    {
        $respuesta = $this->pedirAlServidor(self::GENEALOGIA, '/1048294/', ['Authorization' => 'Basic ' . base64_encode('propietario:' . self::TOKEN)]);

        $this->assertSame(200, $respuesta['status']);
        $this->assertSame(['private, no-store'], $respuesta['headers']['cache-control']);
        $this->assertContains('Authorization', $respuesta['headers']['vary']);
    }

    /** What is known to exist does ask for the credentials; only its absence is a 404. */
    public function testTheAccountAreaAsksForCredentialsInsteadOfPretendingNotToExist(): void
    {
        $respuesta = $this->pedirAlServidor(self::GENEALOGIA, '/0/');

        $this->assertSame(401, $respuesta['status']);
        $this->assertArrayHasKey('www-authenticate', $respuesta['headers']);
    }

    /**
     * ob_gzhandler already sends `Vary: Accept-Encoding` on every response, compressed or not, so
     * HttpSecurityHeaders must not send its own: it was harmless but every response carried the same
     * header twice. It has to be there exactly once, also next to the owner's `Vary: Authorization`.
     */
    public function testVaryAcceptEncodingIsSentOnceWhetherOrNotTheResponseIsCompressed(): void
    {
        if (!extension_loaded('zlib')) {
            $this->markTestSkipped('Without zlib the app neither compresses nor sends Vary: Accept-Encoding.');
        }

        $propietario = ['Authorization' => 'Basic ' . base64_encode('propietario:' . self::TOKEN)];
        $casos = [
            'home, sin comprimir' => ['/', []],
            'home, comprimida' => ['/', ['Accept-Encoding' => 'gzip']],
            'un 404, comprimido' => ['/99999999/', ['Accept-Encoding' => 'gzip']],
            'pagina del propietario, sin comprimir' => ['/1048294/', $propietario],
            'pagina del propietario, comprimida' => ['/1048294/', $propietario + ['Accept-Encoding' => 'gzip']],
        ];
        foreach ($casos as $nombre => [$uri, $cabeceras]) {
            $respuesta = $this->pedirAlServidor(self::GENEALOGIA, $uri, $cabeceras);

            $valores = [];
            foreach ($respuesta['headers']['vary'] ?? [] as $linea) {
                foreach (explode(',', $linea) as $valor) {
                    $valores[] = strtolower(trim($valor));
                }
            }
            $this->assertSame(1, count(array_keys($valores, 'accept-encoding', true)), "{$nombre}: Vary was " . implode(' | ', $respuesta['headers']['vary'] ?? ['(none)']));
        }
    }
}
