<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use App\Support\Datos\Migrator;

/**
 * Para las pruebas de extremo a extremo que quieren su propia base de datos en lugar de la compartida de
 * PruebaDeSitio: una base SQLite del sitio de genealogía, migrada, con lo que la prueba siembre en `sembrar()`, y un
 * pedido por proceso de PHP (tests/Support/request.php) contra ella. Quien lo usa pone `PREFIJO_DE_LA_BASE` y, si siembra datos, redefine `sembrar()`; y,
 * si necesita variables de entorno propias en todos sus pedidos, `entornoBase()`.
 */
trait ConPeticiones
{
    protected static string $dir;

    public static function setUpBeforeClass(): void
    {
        self::$dir = sys_get_temp_dir() . '/' . self::PREFIJO_DE_LA_BASE . '-' . getmypid();
        @mkdir(self::$dir, 0777, true);
        $db = new Database('sqlite:' . self::$dir . '/genealogy.sqlite');
        $migrator = Migrator::forSite($db, 'genealogy');
        $migrator->migrate();
        $migrator->seed();
        self::sembrar($db);
    }

    public static function tearDownAfterClass(): void
    {
        exec('rm -rf ' . escapeshellarg(self::$dir));
    }

    /** Lo que la prueba agrega a la base ya migrada. */
    protected static function sembrar(Database $db): void
    {
    }

    /** Variables de entorno de todos los pedidos de esta prueba (lo que un pedido pase por `$env` gana). @return array<string, string> */
    protected function entornoBase(): array
    {
        return [];
    }

    protected function db(): Database
    {
        return new Database('sqlite:' . self::$dir . '/genealogy.sqlite');
    }

    /** @return string lo que el sitio ha escrito en su registro hasta ahora */
    protected function registro(): string
    {
        return (string)@file_get_contents(self::$dir . '/app.log');
    }

    /**
     * Un pedido. `$secreto` es la credencial que manda el navegador (cualquier usuario con esa clave).
     *
     * @param array<string, string> $post
     * @param array<string, string> $env
     * @return array{int, string, string} [estado, cuerpo, id de la sesión]
     */
    protected function pedir(string $uri, string $metodo = 'GET', array $post = [], ?string $sid = null, ?string $secreto = null, array $env = []): array
    {
        $autorizacion = $secreto === null ? '' : 'Basic ' . base64_encode('alguien:' . $secreto);

        return Proceso::pedido(
            ['tudominio.local', $uri, $metodo, http_build_query($post), $sid ?? '', $autorizacion],
            $env + $this->entornoBase() + ['DB_DSN_GENEALOGY' => 'sqlite:' . self::$dir . '/genealogy.sqlite', 'LOG_FILE' => self::$dir . '/app.log']
        );
    }

    /** @return array{string, string} [id de la sesión, token CSRF] de la página en `$uri` */
    protected function formulario(string $uri, ?string $secreto = null): array
    {
        [$codigo, $cuerpo, $sid] = $this->pedir($uri, secreto: $secreto);
        $this->assertSame(200, $codigo, $uri);
        preg_match('/name="csrf_token" value="([^"]+)"/', $cuerpo, $m);
        $this->assertNotEmpty($m, "no CSRF token on {$uri}");

        return [$sid, $m[1]];
    }
}
