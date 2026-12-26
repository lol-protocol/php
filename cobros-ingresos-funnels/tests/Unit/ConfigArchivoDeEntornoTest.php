<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Nucleo\CredencialesDeLaBase;
use App\Nucleo\ArchivoDeEntorno;
use App\Nucleo\Config;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * La app lee su configuracion tambien de un archivo .env (el que deja vps-setup/06_A con DATABASE_URL), pero lo que se define de verdad en el
 * entorno gana siempre, y el archivo solo puede definir una lista cerrada de nombres: nunca APP_ENV.
 */
final class ConfigArchivoDeEntornoTest extends TestCase
{
    private const NOMBRES = ['APP_ENV', 'APP_ENV_FILE', 'DB_SSLMODE', 'DATABASE_URL', 'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'APP_TIMEZONE'];

    /** @var array<string, string|false> */
    private array $entornoOriginal = [];
    /** @var list<string> */
    private array $archivos = [];

    protected function setUp(): void
    {
        foreach (self::NOMBRES as $nombre) {
            $this->entornoOriginal[$nombre] = getenv($nombre);
            putenv($nombre);   // sin valor: la variable deja de existir
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->entornoOriginal as $nombre => $valor) {
            putenv($valor === false ? $nombre : "{$nombre}={$valor}");
        }
        ArchivoDeEntorno::usar(null);
        foreach ($this->archivos as $archivo) {
            @unlink($archivo);
        }
    }

    private function archivo(string $contenido): void
    {
        $ruta = tempnam(sys_get_temp_dir(), 'env');
        self::assertIsString($ruta);
        file_put_contents($ruta, $contenido);
        $this->archivos[] = $ruta;
        ArchivoDeEntorno::usar($ruta);
    }

    /** @return array<string, string> */
    private static function base(): array
    {
        return Config::variablesObligatorias(['DB_NAME' => 'x', 'DB_USER' => 'x', 'DB_PASSWORD' => 'x']);
    }

    public function testLeeLaBaseDeUnaDatabaseUrlComoLaQueDejaVpsSetup(): void
    {
        $this->archivo("DATABASE_URL=postgresql://app_cobros:0123abcd@localhost:5432/app_cobros\n");

        self::assertSame(['DB_NAME' => 'app_cobros', 'DB_USER' => 'app_cobros', 'DB_PASSWORD' => '0123abcd'], self::base());
        self::assertSame('localhost', Config::variable('DB_HOST', 'por-defecto'));
        self::assertSame('5432', Config::variable('DB_PORT', '9999'));
    }

    public function testElEntornoRealGanaAlArchivoYUnaDbSueltaGanaALaUrl(): void
    {
        $this->archivo("DATABASE_URL=postgresql://usuario_url:clave_url@host-url:6543/base_url\nDB_USER=usuario_suelto\nDB_NAME=base_del_archivo\n");
        putenv('DB_NAME=base_del_entorno');

        $base = self::base();

        self::assertSame('base_del_entorno', $base['DB_NAME'], 'el entorno del proceso gana al archivo, que tambien la define');
        self::assertSame('usuario_suelto', $base['DB_USER'], 'DB_USER suelto, en el archivo, gana a la URL');
        self::assertSame('clave_url', $base['DB_PASSWORD'], 'lo que no esta suelto sale de la URL');
    }

    public function testUnaDatabaseUrlDelEntornoTambienSirve(): void
    {
        putenv('DATABASE_URL=postgres://u:p@h/b');
        ArchivoDeEntorno::usar(false);

        self::assertSame(['DB_NAME' => 'b', 'DB_USER' => 'u', 'DB_PASSWORD' => 'p'], self::base());
        self::assertSame('h', Config::variable('DB_HOST', 'x'));
        self::assertSame('5432', Config::variable('DB_PORT', '5432'), 'sin puerto en la URL, el de por defecto');
    }

    public function testLaClaveConCaracteresEspecialesSeDecodifica(): void
    {
        $this->archivo("DATABASE_URL=postgresql://us%40er:p%40ss%3Aw%2Frd@localhost/mi%20base\n");

        self::assertSame(['DB_NAME' => 'mi base', 'DB_USER' => 'us@er', 'DB_PASSWORD' => 'p@ss:w/rd'], self::base());
    }

    /** El punto de seguridad: un archivo no puede convertir produccion en desarrollo (con sus valores por defecto y el seed). */
    public function testElArchivoNoPuedeActivarElModoDesarrollo(): void
    {
        $this->archivo("APP_ENV=dev\nAPP_ENV_FILE=/etc/passwd\nPATH=/tmp\n");

        self::assertFalse(Config::esDesarrollo());
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Faltan variables de entorno: DB_NAME, DB_USER, DB_PASSWORD');
        self::base();
    }

    public function testSoloSeLeenLosNombresDeLaListaCerrada(): void
    {
        $this->archivo("APP_TIMEZONE=America/Argentina/Buenos_Aires\nOTRA_COSA=1\nAPP_ENV=dev\nDB_PASSWORD=de-la-lista\n");

        self::assertSame('America/Argentina/Buenos_Aires', Config::zonaHoraria());
        self::assertSame('de-la-lista', Config::variable('DB_PASSWORD', 'x'));
        // Lo que no esta en la lista no sale del archivo, ni siquiera pidiendolo por su nombre: hoy esDesarrollo() lee getenv() directo, pero
        // si alguien lo cambia para que pase por Config::variable(), un APP_ENV=dev en el archivo no puede volver a abrir produccion.
        self::assertSame('por-defecto', Config::variable('OTRA_COSA', 'por-defecto'));
        self::assertSame('no-es-dev', Config::variable('APP_ENV', 'no-es-dev'), 'APP_ENV en el archivo no se lee');
        self::assertNotContains('OTRA_COSA', ArchivoDeEntorno::VARIABLES);
        self::assertNotContains('APP_ENV', ArchivoDeEntorno::VARIABLES);
    }

    public function testElFormatoDelArchivo(): void
    {
        $this->archivo(
            "# un comentario\r\n\r\n"
            . "DB_NAME=\"con comillas dobles\"\r\n"
            . "DB_USER='con comillas simples'\n"
            . "  DB_PASSWORD  =sin-espacios-en-el-nombre\n"      // un nombre con espacios no es una variable
            . "DB_HOST=host.ejemplo\n"
            . "DB_PORT=\n"                                         // vacia: no cuenta
        );

        self::assertSame('con comillas dobles', Config::variable('DB_NAME', 'x'));
        self::assertSame('con comillas simples', Config::variable('DB_USER', 'x'));
        self::assertSame('host.ejemplo', Config::variable('DB_HOST', 'x'));
        self::assertSame('x', Config::variable('DB_PASSWORD', 'x'), 'el nombre con espacios no se lee');
        self::assertSame('5432', Config::variable('DB_PORT', '5432'), 'una variable vacia es como no tenerla');
    }

    public function testUnaUrlMalArmadaDaUnErrorQueNoRepiteLaClave(): void
    {
        foreach (['mysql://u:CLAVESECRETA@h/b', 'postgresql://u:CLAVESECRETA@/b', 'postgresql://:CLAVESECRETA@h/b', 'postgresql://u:CLAVESECRETA@h', 'no es una url CLAVESECRETA'] as $url) {
            $this->archivo("DATABASE_URL={$url}\n");
            try {
                self::base();
                self::fail("tenia que fallar: {$url}");
            } catch (RuntimeException $e) {
                self::assertStringContainsString('DATABASE_URL no es una dirección de PostgreSQL válida', $e->getMessage());
                self::assertStringNotContainsString('CLAVESECRETA', $e->getMessage(), 'el error no puede llevar la clave');
            }
        }
    }

    public function testUnArchivoQueNoExisteNoEsUnError(): void
    {
        ArchivoDeEntorno::usar(sys_get_temp_dir() . '/no-existe-' . uniqid());

        self::assertSame('por-defecto', Config::variable('DB_HOST', 'por-defecto'));
    }

    public function testUnArchivoQueNoSePuedeLeerDiceCual(): void
    {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            self::markTestSkipped('root lee cualquier archivo: no se puede probar un permiso denegado');
        }
        $this->archivo("DB_NAME=x\n");
        chmod($this->archivos[0], 0000);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No se puede leer el archivo de configuración');
        Config::variable('DB_NAME', 'x');
    }

    public function testElArchivoSeBuscaConAppEnvFile(): void
    {
        $ruta = tempnam(sys_get_temp_dir(), 'env');
        self::assertIsString($ruta);
        $this->archivos[] = $ruta;
        file_put_contents($ruta, "DB_NAME=del-archivo-explicito\n");
        putenv("APP_ENV_FILE={$ruta}");
        ArchivoDeEntorno::usar(null);

        self::assertSame('del-archivo-explicito', Config::variable('DB_NAME', 'x'));
    }

    public function testElSslmodeDeLaUrlLlegaALaConexionYUnoInventadoEsUnError(): void
    {
        putenv('DATABASE_URL=postgres://u:p@h/b?sslmode=verify-full');
        self::assertSame('verify-full', CredencialesDeLaBase::leer()['sslmode'] ?? null);

        putenv('DB_SSLMODE=require');
        self::assertContains('require', CredencialesDeLaBase::leer(), 'la suelta gana a la URL');

        putenv('DB_SSLMODE=require;host=otro');
        $this->expectExceptionMessage('DB_SSLMODE');
        CredencialesDeLaBase::leer();
    }
}

