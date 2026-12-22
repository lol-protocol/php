<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\TestCase;
use Tests\Support\ConRastreoDeEnlaces;
use Tests\Support\ServidorDePrueba;

/**
 * Follows every link of the seeded sites, page by page, the way a crawler does, and asks that none of them
 * redirect or answer 404. The canonical 301 makes a link written by hand work anyway, at the cost of one more
 * request (and of a URL that is not the one a search engine should see); `enlace()` and `accion()` exist so
 * nobody writes one, and this is what notices when somebody does. A broken link here is a bug in a view.
 *
 * Real requests, to PHP's built-in server (headers are invisible from the CLI: see ResponseHeadersTest).
 */
class EnlacesTest extends TestCase
{
    use ConRastreoDeEnlaces;
    use ServidorDePrueba;

    private const GENEALOGIA = 'tudominio.local';
    private const POS = 'contrastocolor.local';
    private const TOKEN = 'token-de-prueba-0123456789';
    /** A crawl that does not end is a bug too (a link that makes a new one every time). */
    private const MAX_PAGINAS = 600;

    public static function setUpBeforeClass(): void
    {
        self::servidorIniciar('enlaces', ['OWNER_TOKEN' => self::TOKEN]);
    }

    public static function tearDownAfterClass(): void
    {
        self::servidorDetener();
    }

    /**
     * One GET, without following redirects.
     *
     * @return array{int, string} status, body
     */
    private function pedir(string $host, string $ruta, bool $propietario): array
    {
        // A crawl makes hundreds of requests and the limiter allows 100 a minute per IP: start each one fresh.
        self::reiniciarLimitador();
        $respuesta = $this->pedirAlServidor($host, $ruta, $propietario ? ['Authorization' => 'Basic ' . base64_encode('propietario:' . self::TOKEN)] : []);

        return [$respuesta['status'], $respuesta['body']];
    }

    public function testGenealogyLinksAreAllCanonicalAndAllExist(): void
    {
        [$paginas, $mal] = $this->recorrer(self::GENEALOGIA, $this->semillas(self::GENEALOGIA, ['/b/10/', '/b/9/', '/b/8/', '/b/7/', '/b/6/', '/b/5/'], false), false);

        $this->assertSame([], $mal, "Enlaces que redirigen o no existen:\n" . implode("\n", $mal));
        $this->assertGreaterThan(40, count($paginas), 'the crawl found almost nothing: is it following links?');
        foreach (['#10', '#9', '#8', '#7', '#6', '#5', 'mx', 'b'] as $tipo) {
            $this->assertContains($tipo, self::tipos($paginas), "the crawl never reached a page of type {$tipo}");
        }
    }

    public function testPosLinksAreAllCanonicalAndAllExist(): void
    {
        [$paginas, $mal] = $this->recorrer(self::POS, $this->semillas(self::POS, ['/b/8/', '/b/7/', '/b/6/', '/b/5/', '/b/4/', '/c/'], false), false);

        $this->assertSame([], $mal, "Enlaces que redirigen o no existen:\n" . implode("\n", $mal));
        $this->assertGreaterThan(15, count($paginas));
        foreach (['#8', '#7', '#6', '#5', '#4', 'b'] as $tipo) {
            $this->assertContains($tipo, self::tipos($paginas), "the crawl never reached a page of type {$tipo}");
        }
    }

    /** The owner sees more (edit, privacy, the account): her links must be as good as a visitor's. */
    public function testTheOwnersLinksAreAllCanonicalAndAllExist(): void
    {
        [$paginas, $mal] = $this->recorrer(self::GENEALOGIA, $this->semillas(self::GENEALOGIA, ['/0/', '/b/10/', '/b/7/'], true), true);
        [$paginasPos, $malPos] = $this->recorrer(self::POS, $this->semillas(self::POS, ['/0/', '/b/8/'], true), true);

        $this->assertSame([], array_merge($mal, $malPos), "Enlaces que redirigen o no existen:\n" . implode("\n", array_merge($mal, $malPos)));
        $this->assertContains('0', self::tipos($paginas), 'the owner reached the account');
        $this->assertContains('0', self::tipos($paginasPos));
    }
}
