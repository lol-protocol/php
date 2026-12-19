<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use App\Support\Datos\Migrator;
use PHPUnit\Framework\TestCase;

/**
 * Base de las pruebas de extremo a extremo de las páginas: una base de datos SQLite migrada y con datos de ejemplo por sitio,
 * y un pedido por proceso de PHP (tests/Support/request.php).
 */
abstract class PruebaDeSitio extends TestCase
{
    protected const GENEALOGIA = 'tudominio.local';

    protected const POS = 'contrastocolor.local';

    protected const TOKEN = 'token-de-prueba-0123456789';

    protected static string $dir;

    public static function setUpBeforeClass(): void
    {
        self::$dir = sys_get_temp_dir() . '/url-routing-pages-' . getmypid();
        @mkdir(self::$dir, 0777, true);

        foreach (['genealogy', 'pos'] as $site) {
            $file = self::$dir . "/{$site}.sqlite";
            @unlink($file);
            $migrator = Migrator::forSite(new Database("sqlite:{$file}"), $site);
            $migrator->migrate();
            $migrator->seed();
        }
    }

    public static function tearDownAfterClass(): void
    {
        exec('rm -rf ' . escapeshellarg(self::$dir));
    }

    /**
     * Runs one request. $tokenConfigurado is the server's OWNER_TOKEN (none by
     * default, the fail-closed case) and $autorizacion the request's
     * Authorization header (none by default, an anonymous visitor).
     *
     * @return array{int, string, string} [status, body, sessionId actually used]
     */
    protected function get(
        string $host,
        string $uri,
        string $method = 'GET',
        string $postBody = '',
        ?string $sessionId = null,
        ?string $tokenConfigurado = null,
        ?string $autorizacion = null,
        array $entorno = []
    ): array {
        $cmd = [PHP_BINARY, '-d', 'display_errors=stderr', __DIR__ . '/request.php',
            $host, $uri, $method, $postBody, $sessionId ?? '', $autorizacion ?? ''];

        // $entorno first: what a test passes wins over the defaults (e.g. a database of its own).
        $env = $entorno + [
            'DB_DSN_GENEALOGY' => 'sqlite:' . self::$dir . '/genealogy.sqlite',
            'DB_DSN_POS' => 'sqlite:' . self::$dir . '/pos.sqlite',
            'LOG_FILE' => self::$dir . '/app.log',
            'SITEMAP_ESTADO_DIR' => self::$dir . '/sitemaps',
            'PATH' => (string)getenv('PATH'),
        ];
        if ($tokenConfigurado !== null) {
            $env['OWNER_TOKEN'] = $tokenConfigurado;
        }

        $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
        $body = (string)stream_get_contents($pipes[1]);
        $stderr = (string)stream_get_contents($pipes[2]);
        proc_close($proc);

        $this->assertMatchesRegularExpression('/STATUS:\d{3}$/', $stderr, "No status for {$uri}; stderr: {$stderr}");
        $this->assertStringNotContainsString('Warning', $stderr, "PHP warning on {$uri}: {$stderr}");
        $this->assertStringNotContainsString('Deprecated', $stderr, "PHP deprecation on {$uri}: {$stderr}");

        preg_match('/^SESSION:(.*)$/m', $stderr, $ms);

        return [(int)substr($stderr, -3), $body, $ms[1] ?? ''];
    }

    /**
     * Starts a session with a real CSRF token by visiting a page that renders one (a
     * product's variantes page always has an "agregar al carrito" form), for tests
     * that need to POST a cart mutation.
     *
     * @return array{string, string} [sessionId, csrfToken]
     */
    protected function primeSession(): array
    {
        [, $body, $sid] = $this->get(self::POS, '/81372047/1/');
        preg_match('/name="csrf_token" value="([^"]+)"/', $body, $m);
        $this->assertNotEmpty($m, 'Could not read a CSRF token from the primed page');

        return [$sid, $m[1]];
    }

    /** A search's canonical URL, as UrlHelper::busqueda() writes it (page 1, text without digits only). */
    protected static function buscar(int $digitos, string $texto): string
    {
        return "/b/{$digitos}/" . str_replace('.', '%2e', strtolower(rawurlencode(mb_strtolower($texto)))) . '/';
    }

    /** The credentials as a browser sends them: HTTP Basic with any user name. */
    protected static function basic(string $clave): string
    {
        return 'Basic ' . base64_encode('propietario:' . $clave);
    }

    /** A request from someone who is not logged in, on a server that has an OWNER_TOKEN. */
    protected function getConTokenConfigurado(string $host, string $uri, ?string $autorizacion = null): array
    {
        return $this->get($host, $uri, tokenConfigurado: self::TOKEN, autorizacion: $autorizacion);
    }

    /** A request carrying the owner's credentials. */
    protected function getComoPropietario(string $host, string $uri): array
    {
        return $this->getConTokenConfigurado($host, $uri, self::basic(self::TOKEN));
    }

    protected function post(string $host, string $uri, array $params, string $sessionId, string $token): array
    {
        $postBody = http_build_query($params + ['csrf_token' => $token]);
        return $this->get($host, $uri, 'POST', $postBody, $sessionId);
    }

    protected const CARLOS = '/6128473108/';

    protected const MANUEL = '/6128473110/';
}
